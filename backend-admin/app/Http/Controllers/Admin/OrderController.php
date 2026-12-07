<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RefundOrderRequest;
use App\Models\Order;
use App\Services\PrepaidOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected PrepaidOrderService $prepaidOrderService
    ) {}

    public function index(Request $request): View
    {
        $query = Order::with(['table', 'user', 'barista', 'customer', 'customerVoucher.voucher', 'payment', 'refund'])
            ->orderByDesc('order_date')
            ->orderByDesc('id');

        if ($request->filled('date')) {
            $query->whereDate('order_date', (string) $request->input('date'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where('order_code', 'like', "%{$search}%");
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(int $id): View
    {
        $order = Order::with(['table', 'user', 'barista', 'customer', 'customerVoucher.voucher', 'items.product', 'items.options', 'payment', 'refund.staff'])
            ->findOrFail($id);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * GET /project/orders/{id}/print — In hóa đơn khổ hẹp (In nhiệt 80mm).
     */
    public function print(int $id): View
    {
        $order = Order::with(['table', 'user', 'barista', 'customer', 'customerVoucher.voucher', 'items.product', 'items.options', 'payment', 'refund.staff'])
            ->findOrFail($id);

        return view('admin.orders.print', compact('order'));
    }

    /**
     * GET /project/orders/{id}/labels — In tem dán ly khổ 50x30mm tách riêng từng ly.
     */
    public function labels(Request $request, int $id): View
    {
        $order = Order::with(['table', 'customer', 'items.product', 'items.options'])
            ->findOrFail($id);

        $onlyItemId = $request->filled('item_id') ? (int) $request->query('item_id') : null;

        $cups = [];
        foreach ($order->items as $item) {
            if ($onlyItemId !== null && (int) $item->id !== $onlyItemId) {
                continue;
            }

            $qty = max(1, (int) $item->quantity);
            $optionsText = $item->options
                ->map(fn ($opt) => $opt->option_name)
                ->filter()
                ->implode(', ');

            for ($i = 1; $i <= $qty; $i++) {
                $cups[] = [
                    'product_name' => $item->product?->name ?? 'Đồ uống',
                    'options_text' => $optionsText,
                    'note' => $item->note,
                ];
            }
        }

        $totalCups = count($cups);
        foreach ($cups as $index => &$cup) {
            $cup['cup_index'] = $index + 1;
            $cup['total_cups'] = $totalCups;
        }
        unset($cup);

        return view('admin.orders.labels', compact('order', 'cups'));
    }

    /**
     * POST /project/orders/{id}/refund — Ghi nhận hoàn tiền & hủy đơn đã thanh toán.
     */
    public function refund(RefundOrderRequest $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $refunded = $this->prepaidOrderService->refundPaidOrder(
            $order,
            $request->user(),
            (string) $request->validated()['reason']
        );

        return redirect()
            ->route('admin.orders.show', $refunded->id)
            ->with('success', "Đã ghi nhận hoàn tiền và hủy đơn {$refunded->order_code}.");
    }
}
