<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RefundOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use App\Services\PrepaidOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected PrepaidOrderService $prepaidOrderService
    ) {}

    /**
     * GET /api/orders
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Order::with(['table', 'user', 'customer', 'items.product', 'payment'])
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('table_id')) {
            $query->where('table_id', (int) $request->input('table_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('order_date', (string) $request->input('date'));
        }

        return OrderResource::collection($query->get());
    }

    /**
     * POST /api/orders (Mở bàn mới)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => ['required', 'integer', 'exists:dining_tables,id'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
        ], [
            'table_id.required' => 'Vui lòng chọn bàn cần mở.',
            'table_id.exists' => 'Bàn được chọn không tồn tại.',
            'customer_id.exists' => 'Khách hàng thành viên không tồn tại.',
        ]);

        $table = DiningTable::findOrFail($validated['table_id']);
        $order = $this->orderService->open(
            $table,
            $request->user(),
            $validated['customer_id'] ?? null
        );

        return response()->json([
            'message' => "Đã mở Bàn số {$table->table_number} thành công.",
            'data' => new OrderResource($order),
        ], 201);
    }

    /**
     * GET /api/orders/{id}
     */
    public function show(int $id): OrderResource
    {
        $order = Order::with(['table', 'user', 'customer', 'items.product', 'payment'])
            ->findOrFail($id);

        return new OrderResource($order);
    }

    /**
     * POST /api/orders/{id}/items (Thêm món vào đơn của bàn)
     */
    public function addItems(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'items' => ['required', 'array', 'min:1'],
                'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
                'items.*.quantity' => ['required', 'integer', 'min:1'],
                'items.*.note' => ['nullable', 'string', 'max:255'],
            ], [
                'items.required' => 'Vui lòng chọn ít nhất 1 món.',
                'items.*.product_id.exists' => 'Món được chọn không tồn tại.',
                'items.*.quantity.min' => 'Số lượng món phải từ 1 trở lên.',
            ]);
            $items = $validated['items'];
        } else {
            $validated = $request->validate([
                'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
                'quantity' => ['nullable', 'integer', 'min:1'],
                'note' => ['nullable', 'string', 'max:255'],
            ], [
                'product_id.required' => 'Vui lòng chọn món đồ uống.',
                'product_id.exists' => 'Món được chọn không tồn tại.',
                'quantity.min' => 'Số lượng món phải từ 1 trở lên.',
            ]);
            $items = [[
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'] ?? 1,
                'note' => $validated['note'] ?? null,
            ]];
        }

        $updatedOrder = $this->orderService->addItems($order, $items);

        return response()->json([
            'message' => 'Đã thêm món vào đơn hàng.',
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * PATCH /api/orders/{id}/items/{item_id} (Sửa số lượng hoặc ghi chú món)
     */
    public function updateItem(Request $request, int $id, int $itemId): JsonResponse
    {
        $order = Order::findOrFail($id);
        $item = OrderItem::where('order_id', $order->id)->findOrFail($itemId);

        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng không hợp lệ.',
        ]);

        $updatedOrder = $this->orderService->updateItem($order, $item, $validated);

        return response()->json([
            'message' => 'Đã cập nhật món trong đơn hàng.',
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * DELETE /api/orders/{id}/items/{item_id} (Xóa món khỏi đơn)
     */
    public function removeItem(int $id, int $itemId): JsonResponse
    {
        $order = Order::findOrFail($id);
        $item = OrderItem::where('order_id', $order->id)->findOrFail($itemId);

        $updatedOrder = $this->orderService->removeItem($order, $item);

        return response()->json([
            'message' => 'Đã xóa món khỏi đơn hàng.',
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * PUT /api/orders/{id}/customer (Gắn thẻ khách hàng thành viên vào đơn để tích điểm/dùng điểm)
     */
    public function attachCustomer(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
        ], [
            'customer_id.exists' => 'Không tìm thấy khách hàng thành viên.',
            'points_redeemed.min' => 'Số điểm quy đổi không được âm.',
        ]);

        $customer = ! empty($validated['customer_id'])
            ? Customer::findOrFail($validated['customer_id'])
            : null;

        $pointsToRedeem = (int) ($validated['points_redeemed'] ?? 0);

        $updatedOrder = $this->orderService->attachCustomer($order, $customer, $pointsToRedeem);

        return response()->json([
            'message' => $customer
                ? "Đã gắn khách hàng {$customer->name} vào đơn hàng."
                : 'Đã gỡ khách hàng khỏi đơn hàng.',
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * POST /api/orders/{id}/transfer (Chuyển bàn)
     */
    public function transfer(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $targetTableId = $request->input('target_table_id')
            ?? $request->input('to_table_id')
            ?? $request->input('table_id');

        $request->merge(['target_table_id' => $targetTableId]);

        $validated = $request->validate([
            'target_table_id' => ['required', 'integer', 'exists:dining_tables,id'],
        ], [
            'target_table_id.required' => 'Vui lòng chọn bàn muốn chuyển đến.',
            'target_table_id.exists' => 'Bàn chuyển đến không tồn tại.',
        ]);

        $targetTable = DiningTable::findOrFail($validated['target_table_id']);
        $updatedOrder = $this->orderService->transferTable($order, $targetTable);

        return response()->json([
            'message' => "Đã chuyển đơn hàng sang Bàn số {$targetTable->table_number}.",
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * POST /api/orders/{id}/cancel (Hủy đơn hàng)
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updatedOrder = $this->orderService->cancel(
            $order,
            (string) ($validated['cancel_reason'] ?? 'Khách hủy đơn')
        );

        return response()->json([
            'message' => 'Đã hủy đơn hàng và trả bàn về trạng thái trống.',
            'data' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * POST /api/orders/{id}/pay (Xác nhận thanh toán hóa đơn)
     */
    public function pay(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,transfer,card'],
            'amount_received' => ['nullable', 'integer', 'min:0'],
            'points_redeemed' => ['nullable', 'integer', 'min:0'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
        ], [
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán phải là tiền mặt, chuyển khoản hoặc thẻ.',
            'amount_received.min' => 'Số tiền khách đưa không được nhỏ hơn 0.',
            'points_redeemed.min' => 'Số điểm sử dụng không được nhỏ hơn 0.',
        ]);

        $paidOrder = $this->orderService->pay($order, $request->user(), $validated);

        return response()->json([
            'message' => 'Thanh toán hóa đơn thành công.',
            'data' => new OrderResource($paidOrder),
        ]);
    }

    /**
     * POST /api/orders/{id}/refund (Hoàn tiền hủy đơn ĐÃ thanh toán — chỉ dành cho Staff / Admin)
     */
    public function refund(RefundOrderRequest $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);
        $refundedOrder = $this->prepaidOrderService->refundPaidOrder(
            $order,
            $request->user(),
            (string) $request->validated()['reason']
        );

        return response()->json([
            'message' => "Đã ghi nhận hoàn tiền và hủy đơn {$refundedOrder->order_code} thành công.",
            'data' => new OrderResource($refundedOrder),
        ]);
    }
}

