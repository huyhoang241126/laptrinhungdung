<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePosOrderRequest;
use App\Http\Resources\Customer\CustomerProductResource;
use App\Models\BankSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Services\LoyaltyService;
use App\Services\PrepaidOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        protected PrepaidOrderService $prepaidOrderService,
        protected LoyaltyService $loyaltyService
    ) {}

    /**
     * GET /project/pos — Màn hình Bán tại quầy cho Nhân viên & Quản trị viên.
     */
    public function index(Request $request): View
    {
        $categories = Category::orderBy('id')->get(['id', 'name']);

        $products = Product::with(['category', 'activeOptionGroups.activeOptions'])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $catalogProducts = CustomerProductResource::collection($products)->resolve($request);

        $tables = DiningTable::orderBy('table_number')->get(['id', 'table_number', 'capacity', 'status']);
        $bankSetting = BankSetting::current();

        return view('admin.pos.index', compact('categories', 'catalogProducts', 'tables', 'bankSetting'));
    }

    /**
     * GET /project/pos/customers/search?q=... — Tìm khách hàng thành viên theo SĐT (không hiện số voucher).
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $keyword = preg_replace('/\s+/', '', trim((string) $request->query('q', '')));
        if ($keyword === '' || mb_strlen($keyword, 'UTF-8') < 3) {
            return response()->json([
                'customers' => [],
            ]);
        }

        $customers = Customer::where('status', 'active')
            ->where(function ($query) use ($keyword) {
                $query->where('phone', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone', 'points', 'lifetime_points']);

        $payload = $customers->map(function (Customer $customer) {
            $lifetime = (int) ($customer->lifetime_points ?? $customer->points ?? 0);
            $tier = $this->loyaltyService->resolveTierInfo($lifetime);

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'points' => (int) $customer->points,
                'tier_name' => $tier['name'],
                'tier_multiplier' => $tier['multiplier'],
            ];
        })->values()->all();

        return response()->json([
            'customers' => $payload,
        ]);
    }

    /**
     * POST /project/pos/orders — Tạo đơn bán tại quầy (tiền mặt hoặc VietQR).
     */
    public function store(StorePosOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->prepaidOrderService->createCounterPosOrder(
            $request->user(),
            $validated['items'],
            (string) $validated['order_type'],
            isset($validated['table_id']) ? (int) $validated['table_id'] : null,
            isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            (string) $validated['payment_method'],
            isset($validated['amount_received']) ? (int) $validated['amount_received'] : null,
            $validated['client_request_id'] ?? null
        );

        $order = $result['order'];

        return response()->json([
            'message' => $order->payment_status === 'paid'
                ? "Đã tạo & thu tiền đơn {$order->order_code} (STT #{$order->queue_number}) thành công."
                : "Đã tạo đơn VietQR {$order->order_code} (STT #{$order->queue_number}), đang chờ khách chuyển khoản.",
            'deduplicated' => (bool) ($result['deduplicated'] ?? false),
            'order' => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'order_type' => $order->order_type,
                'queue_number' => (int) $order->queue_number,
                'table_id' => $order->table_id,
                'table_number' => $order->table?->table_number ? (int) $order->table->table_number : null,
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer?->name ?? 'Khách lẻ',
                'customer_phone' => $order->customer?->phone,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'preparation_status' => $order->preparation_status,
                'total_amount' => (int) $order->total_amount,
                'final_amount' => (int) $order->final_amount,
                'amount_received' => (int) ($order->payment?->amount_received ?? 0),
                'change_amount' => (int) ($order->payment?->change_amount ?? 0),
                'points_earned' => (int) $order->points_earned,
                'transfer_content' => $order->transfer_content,
                'print_url' => route('admin.orders.print', $order->id),
                'labels_url' => route('admin.orders.labels', $order->id),
                'confirm_payment_url' => route('admin.barista.confirm-payment', $order->id),
            ],
            'vietqr' => $result['vietqr'],
        ], 201);
    }
}

