<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RefundOrderRequest;
use App\Models\Order;
use App\Services\PrepaidOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BaristaController extends Controller
{
    public function __construct(
        protected PrepaidOrderService $prepaidOrderService
    ) {}

    public function index(): View
    {
        return view('admin.barista.index');
    }

    /**
     * GET /project/barista/feed
     * Trả JSON 4 nhóm đơn trong ngày hôm nay cho màn hình Kanban Pha chế gần thời gian thực (polling).
     */
    public function feed(): JsonResponse
    {
        $today = now()->toDateString();
        $relations = ['table', 'customer', 'barista', 'customerVoucher.voucher', 'items.product', 'items.options', 'payment', 'refund.staff'];

        $awaitingPayment = Order::with($relations)
            ->whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['pending_verification', 'unpaid'])
            ->orderByRaw("CASE WHEN payment_status = 'pending_verification' THEN 0 WHEN payment_method = 'pending_cash' THEN 1 ELSE 2 END")
            ->orderBy('order_date')
            ->get()
            ->map(fn (Order $o) => $this->serializeOrderCard($o))
            ->values();

        $waiting = Order::with($relations)
            ->whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->where('preparation_status', 'waiting')
            ->orderBy('order_date')
            ->get()
            ->map(fn (Order $o) => $this->serializeOrderCard($o))
            ->values();

        $preparing = Order::with($relations)
            ->whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->where('preparation_status', 'preparing')
            ->orderBy('updated_at')
            ->get()
            ->map(fn (Order $o) => $this->serializeOrderCard($o))
            ->values();

        $recentServed = Order::with($relations)
            ->whereDate('order_date', $today)
            ->where('preparation_status', 'served')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (Order $o) => $this->serializeOrderCard($o))
            ->values();

        return response()->json([
            'server_time' => now()->format('H:i:s'),
            'awaiting_payment' => $awaitingPayment,
            'waiting' => $waiting,
            'preparing' => $preparing,
            'recent_served' => $recentServed,
        ]);
    }

    /**
     * POST /project/barista/orders/{order}/confirm-payment
     * Hỗ trợ cả xác nhận VietQR và thu tiền mặt tại quầy (kèm nhập tiền khách đưa & tính tiền thừa).
     */
    public function confirmPayment(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'amount_received' => ['nullable', 'integer', 'min:0'],
        ], [
            'amount_received.integer' => 'Số tiền khách đưa phải là số nguyên hợp lệ.',
            'amount_received.min' => 'Số tiền khách đưa không được nhỏ hơn 0.',
        ]);

        $amountReceived = array_key_exists('amount_received', $validated) && $validated['amount_received'] !== null
            ? (int) $validated['amount_received']
            : null;

        $updated = $this->prepaidOrderService->confirmPayment(
            $order,
            $request->user(),
            $amountReceived
        );

        $changeAmount = (int) ($updated->payment?->change_amount ?? 0);
        $msg = $updated->payment?->payment_method === 'cash'
            ? 'Đã thu tiền mặt đơn '.$updated->order_code.' (Tiền thừa trả khách: '.number_format($changeAmount, 0, ',', '.').' đ).'
            : "Đã xác nhận thanh toán cho đơn {$updated->order_code} (chuyển sang Chờ pha chế).";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $msg,
                'change_amount' => $changeAmount,
                'order' => $this->serializeOrderCard($updated),
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * POST /project/barista/orders/{order}/status
     */
    public function updateStatus(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:preparing,served'],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái pha chế.',
            'status.in' => 'Trạng thái pha chế không hợp lệ.',
        ]);

        $updated = $this->prepaidOrderService->updatePreparationStatus(
            $order,
            $validated['status'],
            $request->user()
        );

        $label = $validated['status'] === 'preparing' ? 'Đang pha chế' : 'Đã lên món (Hoàn tất)';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => "Đơn {$updated->order_code} đã chuyển sang: {$label}.",
                'order' => $this->serializeOrderCard($updated),
            ]);
        }

        return back()->with('success', "Đơn {$updated->order_code} đã chuyển sang: {$label}.");
    }

    /**
     * POST /project/barista/orders/{order}/cancel
     */
    public function cancel(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? 'Thu ngân hủy đơn chưa thanh toán'));
        $cancelled = $this->prepaidOrderService->cancelOrder($order, $reason, null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => "Đã hủy đơn hàng {$cancelled->order_code}.",
                'order' => $this->serializeOrderCard($cancelled),
            ]);
        }

        return back()->with('success', "Đã hủy đơn hàng {$cancelled->order_code}.");
    }

    /**
     * POST /project/barista/orders/{order}/refund
     */
    public function refund(RefundOrderRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        $refunded = $this->prepaidOrderService->refundPaidOrder(
            $order,
            $request->user(),
            (string) $request->validated()['reason']
        );

        $msg = "Đã ghi nhận hoàn tiền và hủy đơn {$refunded->order_code} thành công.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $msg,
                'order' => $this->serializeOrderCard($refunded),
            ]);
        }

        return back()->with('success', $msg);
    }

    protected function serializeOrderCard(Order $order): array
    {
        $paymentMethod = $order->payment_method ?? ($order->payment?->payment_method ?? 'vietqr');

        $paymentBadge = 'VIETQR';
        if ($paymentMethod === 'voucher' || ((int) $order->final_amount === 0 && $order->payment_status === 'paid')) {
            $paymentBadge = 'VOUCHER 0Đ';
        } elseif ($paymentMethod === 'pending_cash') {
            $paymentBadge = 'CHỜ THU TIỀN MẶT';
        } elseif ($paymentMethod === 'cash') {
            $paymentBadge = 'TIỀN MẶT';
        } elseif ($paymentMethod !== 'vietqr') {
            $paymentBadge = strtoupper($paymentMethod);
        }

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'order_type' => $order->order_type ?? 'dine_in',
            'queue_number' => $order->queue_number !== null ? (int) $order->queue_number : null,
            'table_id' => $order->table_id,
            'table_number' => (int) ($order->table?->table_number ?? 0),
            'customer_name' => $order->customer?->name ?? 'Khách lẻ',
            'customer_phone' => $order->customer?->phone,
            'barista_name' => $order->barista?->name,
            'order_time' => $order->order_date?->format('H:i'),
            'expires_time' => $order->expires_at?->format('H:i'),
            'estimated_ready_time' => $order->estimated_ready_at?->format('H:i'),
            'minutes_ago' => $order->order_date ? (int) max(0, $order->order_date->diffInMinutes(now())) : 0,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $paymentMethod,
            'preparation_status' => $order->preparation_status,
            'payment_badge' => $paymentBadge,
            'total_amount' => (int) $order->total_amount,
            'discount_amount' => (int) $order->discount_amount,
            'final_amount' => (int) $order->final_amount,
            'change_amount' => (int) ($order->payment?->change_amount ?? 0),
            'points_earned' => (int) $order->points_earned,
            'transfer_content' => $order->transfer_content ?: ('COFFEE '.str_replace('-', '', $order->order_code)),
            'voucher_code' => $order->customerVoucher?->voucher?->code,
            'print_url' => route('admin.orders.print', $order->id),
            'labels_url' => route('admin.orders.labels', $order->id),
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product?->name ?? 'Món đồ uống',
                'quantity' => (int) $item->quantity,
                'price' => (int) $item->price,
                'amount' => (int) $item->amount,
                'note' => $item->note,
                'options' => $item->relationLoaded('options')
                    ? $item->options->map(fn ($opt) => [
                        'group_name' => $opt->group_name,
                        'option_name' => $opt->option_name,
                        'extra_price' => (int) $opt->extra_price,
                    ])->values()->all()
                    : [],
            ])->values()->all(),
        ];
    }
}
