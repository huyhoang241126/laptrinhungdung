<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\CustomerProductResource;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CustomerCatalogController extends Controller
{
    /**
     * GET /api/ping (Public — dùng cho Mobile App kiểm tra kết nối Dynamic-IP)
     */
    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'coffee-shop-api-v2',
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * GET /api/customer/tables/verify-qr?token=... (hoặc ?table_number=... khi bật ALLOW_MANUAL_TABLE)
     */
    public function verifyQr(Request $request): JsonResponse
    {
        $table = null;

        if ($request->filled('token')) {
            $rawToken = trim((string) $request->query('token'));
            if (str_starts_with($rawToken, 'COFFEE_QR|')) {
                $rawToken = trim(substr($rawToken, strlen('COFFEE_QR|')));
            }
            if ($rawToken !== '') {
                $table = DiningTable::where('qr_token', $rawToken)->first();
            }
        } elseif ($request->filled('table_number')) {
            if (! config('cafe.allow_manual_table', false)) {
                return response()->json([
                    'message' => 'Chức năng chọn số bàn thủ công đang tắt. Vui lòng quét mã QR tại bàn.',
                    'errors' => [
                        'table_number' => ['Chức năng chọn số bàn thủ công đang tắt. Vui lòng quét mã QR tại bàn.'],
                    ],
                ], 422);
            }

            $tableNumber = (int) $request->query('table_number');
            if ($tableNumber > 0) {
                $table = DiningTable::where('table_number', $tableNumber)->first();
            }
        }

        if (! $table) {
            return response()->json([
                'message' => 'Mã QR bàn không hợp lệ hoặc đã thay đổi.',
                'errors' => [
                    'token' => ['Mã QR bàn không hợp lệ hoặc đã thay đổi.'],
                ],
            ], 422);
        }

        $payload = [
            'table_id' => $table->id,
            'table_number' => (int) $table->table_number,
            'capacity' => (int) $table->capacity,
            'status' => $table->status,
            'qr_token' => $table->qr_token,
        ];

        return response()->json([
            'message' => "Đã nhận diện Bàn số {$table->table_number}.",
            'data' => $payload,
        ] + $payload);
    }

    /**
     * GET /api/customer/categories
     */
    public function categories(): JsonResponse
    {
        $categories = Category::withCount([
            'products',
            'products as available_products_count' => fn ($q) => $q->where('status', 'available'),
        ])
            ->orderBy('id')
            ->get()
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'description' => $cat->description,
                'products_count' => (int) $cat->products_count,
                'available_products_count' => (int) $cat->available_products_count,
            ]);

        return response()->json([
            'data' => $categories,
        ]);
    }

    /**
     * GET /api/customer/products?category_id=&search=&best_seller=
     */
    public function products(Request $request): AnonymousResourceCollection
    {
        $soldByProduct = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->where('orders.payment_status', 'paid')
                    ->orWhere('orders.status', 'completed');
            })
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('order_items.product_id')
            ->pluck('total_sold', 'product_id');

        $positiveSold = $soldByProduct
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn (int $qty) => $qty > 0)
            ->sortDesc();

        if ($positiveSold->isNotEmpty()) {
            $bestSellerIds = $positiveSold->keys()->take(4)->map(fn ($id) => (int) $id)->values()->all();
        } else {
            // Fallback 4 món available đầu tiên nếu quán chưa có đơn thanh toán nào
            $bestSellerIds = Product::where('status', 'available')
                ->orderBy('id')
                ->limit(4)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $query = Product::with(['category', 'activeOptionGroups.activeOptions'])
            ->whereIn('category_id', Category::select('id'))
            ->orderBy('category_id')
            ->orderBy('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where('name', 'like', "%{$keyword}%");
        }

        if ($request->boolean('best_seller')) {
            $query->whereIn('id', $bestSellerIds ?: [0]);
        }

        $products = $query->get()->map(function (Product $product) use ($soldByProduct, $bestSellerIds) {
            $product->total_sold = (int) ($soldByProduct[$product->id] ?? 0);
            $product->is_best_seller = in_array((int) $product->id, $bestSellerIds, true);

            return $product;
        });

        return CustomerProductResource::collection($products);
    }

    /**
     * GET /api/customer/products/{id}
     * Trả thông tin chi tiết 1 món kèm toàn bộ nhóm tùy chọn và tùy chọn đang hoạt động.
     */
    public function show(int $id): CustomerProductResource
    {
        $product = Product::with(['category', 'activeOptionGroups.activeOptions'])->findOrFail($id);

        return new CustomerProductResource($product);
    }
}

