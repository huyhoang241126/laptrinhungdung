<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerOrderRequest;
use App\Http\Resources\Customer\CustomerOrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\IdempotencyService;
use App\Services\PrepaidOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerOrderController extends Controller
{
    public function __construct(
        protected PrepaidOrderService $prepaidOrderService,
        protected IdempotencyService $idempotencyService
    ) {}

    /**
     * POST /api/customer/orders
     */
    public function store(StoreCustomerOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var Customer $customer */
        $customer = $request->user();
        $idempotencyKey = $request->header('Idempotency-Key') ?? $request->header('X-Idempotency-Key');

        return $this->idempotencyService->execute(
            $customer,
            $idempotencyKey,
            'POST /api/customer/orders',
            $validated,
            function () use ($request, $customer, $validated): array {
                $result = $this->prepaidOrderService->createCustomerOrder(
                    $customer,
                    $validated['qr_token'] ?? null,
                    $validated['items'] ?? [],
                    $validated['customer_voucher_id'] ?? null,
                    (string) ($validated['order_type'] ?? 'dine_in'),
                    (string) ($validated['payment_method'] ?? 'vietqr')
                );

                /** @var Order $order */
                $order = $result['order'];
                $orderPayload = (new CustomerOrderResource($order))->resolve($request);

                if ($order->final_amount === 0) {
                    $message = 'Đặt món đổi thưởng 0đ thành công! Đơn hàng đã chuyển tới quầy pha chế.';
                } elseif ($order->payment_method === 'pending_cash') {
                    $message = 'Đặt đơn thành công! Vui lòng thanh toán tiền mặt tại quầy thu ngân.';
                } else {
                    $message = 'Tạo đơn hàng thành công. Vui lòng quét mã VietQR để thanh toán.';
                }

                return [
                    'message' => $message,
                    'order' => $orderPayload,
                    'vietqr' => $result['vietqr'],
                    'data' => [
                        'order' => $orderPayload,
                        'vietqr' => $result['vietqr'],
                    ],
                ];
            },
            201
        );
    }

    /**
     * POST /api/customer/orders/{id}/confirm-transfer
     */
    public function confirmTransfer(Request $request, int $id): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $order = Order::findOrFail($id);

        $updatedOrder = $this->prepaidOrderService->markCustomerTransferred($order, $customer);
        $freshPoints = (int) $customer->fresh()->points;
        $orderPayload = (new CustomerOrderResource($updatedOrder))->resolve($request);

        return response()->json([
            'message' => $updatedOrder->payment_status === 'paid'
                ? 'Thanh toán thành công! Đơn hàng đã được chuyển vào quầy pha chế.'
                : 'Đã gửi xác nhận chuyển khoản. Thu ngân đang kiểm tra giao dịch của bạn.',
            'order' => $orderPayload,
            'customer_points' => $freshPoints,
            'data' => [
                'order' => $orderPayload,
                'customer_points' => $freshPoints,
            ],
        ]);
    }

    /**
     * POST /api/customer/orders/{id}/cancel
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $cancelledOrder = $this->prepaidOrderService->cancelOrder(
            $order,
            (string) ($validated['reason'] ?? 'Khách hàng hủy đơn'),
            $customer
        );

        $orderPayload = (new CustomerOrderResource($cancelledOrder))->resolve($request);

        return response()->json([
            'message' => 'Đã hủy đơn hàng thành công.',
            'order' => $orderPayload,
            'data' => $orderPayload,
        ]);
    }

    /**
     * GET /api/customer/orders
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var Customer $customer */
        $customer = $request->user();

        $query = Order::with([
            'table',
            'customerVoucher.voucher.freeProduct',
            'items.product',
            'items.options',
            'payment',
            'refund.staff',
        ])
            ->where('customer_id', $customer->id)
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        return CustomerOrderResource::collection($query->get());
    }

    /**
     * GET /api/customer/orders/{id}
     */
    public function show(Request $request, int $id): CustomerOrderResource|JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();

        $order = Order::with([
            'table',
            'customerVoucher.voucher.freeProduct',
            'items.product',
            'items.options',
            'payment',
            'refund.staff',
        ])->findOrFail($id);

        if ((int) $order->customer_id !== (int) $customer->id) {
            return response()->json([
                'message' => 'Bạn không có quyền xem đơn hàng của khách hàng khác.',
            ], 403);
        }

        return new CustomerOrderResource($order);
    }
}

