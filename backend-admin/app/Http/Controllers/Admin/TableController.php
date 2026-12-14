<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Reservation;
use App\Services\OrderService;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    public function index(): View
    {
        $tables = DiningTable::orderBy('table_number')->get();
        $reservations = Reservation::with('table')->orderByDesc('reservation_time')->limit(25)->get();

        $tableSummaries = [];
        foreach ($tables as $table) {
            $orders = $this->resolveCurrentSessionOrders($table);
            $tableSummaries[$table->id] = $this->buildTableSessionSummary($table, $orders);
        }

        return view('admin.tables.index', compact('tables', 'reservations', 'tableSummaries'));
    }

    /**
     * GET /project/tables/{id}/current-orders — Trả JSON danh sách món đang gọi & thời gian chờ của bàn trong phiên hiện tại.
     */
    public function currentOrders(int $id): JsonResponse
    {
        $table = DiningTable::findOrFail($id);
        $orders = $this->resolveCurrentSessionOrders($table);
        $summary = $this->buildTableSessionSummary($table, $orders);

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'table' => [
                'id' => $table->id,
                'table_number' => (int) $table->table_number,
                'capacity' => (int) $table->capacity,
                'status' => $table->status,
                'occupied_at_iso' => $table->occupied_at?->toIso8601String(),
                'occupied_at_label' => $table->occupied_at?->format('H:i d/m/Y'),
            ],
            'summary' => $summary,
            'orders' => $orders->map(fn (Order $order): array => $this->serializeTableOrder($order))->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'integer', 'min:1', 'unique:dining_tables,table_number'],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
        ], [
            'table_number.required' => 'Vui lòng nhập số bàn.',
            'table_number.unique' => 'Số bàn này đã tồn tại.',
            'capacity.required' => 'Vui lòng nhập sức chứa.',
        ]);

        DiningTable::create([
            'table_number' => $validated['table_number'],
            'capacity' => $validated['capacity'],
            'status' => 'empty',
        ]);

        return redirect()->route('admin.tables.index')
            ->with('success', "Đã thêm Bàn số {$validated['table_number']}.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $table = DiningTable::findOrFail($id);

        $validated = $request->validate([
            'table_number' => ['required', 'integer', 'min:1', Rule::unique('dining_tables', 'table_number')->ignore($table->id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $table->update($validated);

        return redirect()->route('admin.tables.index')
            ->with('success', "Đã cập nhật Bàn số {$table->table_number}.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $table = DiningTable::findOrFail($id);

        if ($table->status === 'occupied' || $table->orders()->exists()) {
            return back()->with('error', "Không thể xóa Bàn số {$table->table_number} vì đang có khách hoặc đã có lịch sử đơn hàng.");
        }

        $num = $table->table_number;
        $table->delete();

        return redirect()->route('admin.tables.index')
            ->with('success', "Đã xóa Bàn số {$num}.");
    }

    /**
     * GET /project/tables/{id}/qr-print — In thẻ QR cho 1 bàn cụ thể.
     */
    public function qrPrint(int $id): View
    {
        $table = DiningTable::findOrFail($id);
        $tables = collect([$table]);

        return view('admin.tables.qr_print', compact('tables'));
    }

    /**
     * GET /project/tables/qr-print-all — In thẻ QR cho tất cả các bàn.
     */
    public function qrPrintAll(): View
    {
        $tables = DiningTable::orderBy('table_number')->get();

        return view('admin.tables.qr_print', compact('tables'));
    }

    /**
     * POST /project/tables/{id}/regenerate-qr — Đổi qr_token mới chống spam đặt đơn ảo.
     */
    public function regenerateQr(int $id): RedirectResponse
    {
        $table = DiningTable::findOrFail($id);
        $table->regenerateQrToken();

        return back()->with('success', "Đã làm mới mã QR chống spam cho Bàn số {$table->table_number}. Vui lòng in lại thẻ QR mới cho bàn.");
    }

    /**
     * POST /project/tables/{id}/release — Trả bàn về trạng thái trống khi khách ra về.
     */
    public function release(int $id): RedirectResponse
    {
        $table = DiningTable::findOrFail($id);
        $table->markEmpty();

        return back()->with('success', "Đã trả Bàn số {$table->table_number} về trạng thái Bàn trống.");
    }

    public function storeReservation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:15'],
            'guest_count' => ['required', 'integer', 'min:1'],
            'table_id' => ['required', 'integer', 'exists:dining_tables,id'],
            'reservation_time' => ['required', 'date'],
        ]);

        Reservation::create($validated + ['status' => 'confirmed']);

        return redirect()->route('admin.tables.index')
            ->with('success', 'Đã tạo lịch đặt bàn mới.');
    }

    public function updateReservationStatus(Request $request, int $id): RedirectResponse
    {
        $reservation = Reservation::with('table')->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,completed'],
        ]);

        if ($validated['status'] === 'completed') {
            $result = $this->orderService->completeReservation($reservation, $request->user());

            return redirect()->route('admin.tables.index')
                ->with('success', "Khách đã nhận Bàn số {$reservation->table?->table_number}: Đã tự động chuyển bàn sang Có khách và mở đơn {$result['order']->order_code}.");
        }

        $reservation->update(['status' => $validated['status']]);

        return redirect()->route('admin.tables.index')
            ->with('success', 'Đã cập nhật trạng thái đặt bàn.');
    }

    /**
     * Lọc đúng các đơn tại bàn thuộc phiên ngồi hiện tại (loại đơn đã hủy/hoàn tiền và đơn phiên trước).
     *
     * @return Collection<int, Order>
     */
    protected function resolveCurrentSessionOrders(DiningTable $table): Collection
    {
        $query = Order::with(['customer', 'items.product', 'items.options', 'payment'])
            ->where('table_id', $table->id)
            ->where('order_type', 'dine_in')
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'refunded');

        if ($table->status === 'occupied') {
            if ($table->occupied_at !== null) {
                $occupiedAt = $table->occupied_at;
                $query->where(function ($q) use ($occupiedAt) {
                    $q->where('order_date', '>=', $occupiedAt)
                        ->orWhereHas('payment', fn ($pq) => $pq->where('payment_time', '>=', $occupiedAt))
                        ->orWhere('status', 'pending')
                        ->orWhereIn('preparation_status', ['waiting', 'preparing']);
                });
            } else {
                $query->where(function ($q) {
                    $q->where('status', 'pending')
                        ->orWhereIn('preparation_status', ['waiting', 'preparing']);
                });
            }
        } else {
            $query->where('status', 'pending')
                ->whereIn('payment_status', ['unpaid', 'pending_verification']);
        }

        return $query->orderBy('order_date')->orderBy('id')->get();
    }

    /**
     * Tổng hợp số món & thời gian chờ của bàn trong phiên hiện tại.
     *
     * @param  Collection<int, Order>  $orders
     * @return array<string, mixed>
     */
    protected function buildTableSessionSummary(DiningTable $table, Collection $orders): array
    {
        $totalOrders = $orders->count();
        $totalItemsCount = (int) $orders->sum(
            fn (Order $order): int => (int) $order->items->sum('quantity')
        );

        $waitingOrders = $orders->filter(fn (Order $order): bool => $this->isOrderWaitingFood($order));

        if ($waitingOrders->isNotEmpty()) {
            $earliestWaitSince = $waitingOrders
                ->map(fn (Order $order): ?CarbonInterface => $this->resolveOrderWaitSince($order))
                ->filter()
                ->sortBy(fn (CarbonInterface $dt): int => $dt->getTimestamp())
                ->first();

            $latestEta = $waitingOrders
                ->pluck('estimated_ready_at')
                ->filter()
                ->sortByDesc(fn (CarbonInterface $dt): int => $dt->getTimestamp())
                ->first();

            $waitMinutes = $this->elapsedMinutes($earliestWaitSince);

            return [
                'mode' => 'waiting_food',
                'total_orders' => $totalOrders,
                'total_items_count' => $totalItemsCount,
                'waiting_orders_count' => $waitingOrders->count(),
                'wait_since_iso' => $earliestWaitSince?->toIso8601String(),
                'wait_minutes' => $waitMinutes,
                'wait_label' => $this->formatDurationLabel($waitMinutes),
                'is_overdue' => $waitMinutes >= 15,
                'estimated_ready_label' => $latestEta?->format('H:i'),
            ];
        }

        if ($table->status === 'occupied') {
            $seatedSince = $table->occupied_at
                ?? $orders->first()?->order_date
                ?? $orders->first()?->created_at;
            $seatedMinutes = $this->elapsedMinutes($seatedSince);

            return [
                'mode' => $orders->isNotEmpty() ? 'all_served' : 'occupied_no_order',
                'total_orders' => $totalOrders,
                'total_items_count' => $totalItemsCount,
                'waiting_orders_count' => 0,
                'wait_since_iso' => $seatedSince?->toIso8601String(),
                'wait_minutes' => $seatedMinutes,
                'wait_label' => $this->formatDurationLabel($seatedMinutes),
                'is_overdue' => false,
                'estimated_ready_label' => null,
            ];
        }

        return [
            'mode' => 'empty',
            'total_orders' => 0,
            'total_items_count' => 0,
            'waiting_orders_count' => 0,
            'wait_since_iso' => null,
            'wait_minutes' => 0,
            'wait_label' => null,
            'is_overdue' => false,
            'estimated_ready_label' => null,
        ];
    }

    /**
     * Chuẩn hóa dữ liệu một đơn thuộc bàn để hiển thị trong Modal chi tiết bàn.
     *
     * @return array<string, mixed>
     */
    protected function serializeTableOrder(Order $order): array
    {
        [$statusLabel, $statusTone] = match (true) {
            $order->payment_status === 'pending_verification' => ['Khách báo đã CK', 'warning'],
            $order->payment_status === 'unpaid' => [
                $order->payment_method === 'pending_cash' ? 'Chờ thu tiền mặt' : 'Chờ chuyển khoản',
                'secondary',
            ],
            $order->preparation_status === 'waiting' => ['Chờ pha chế', 'info'],
            $order->preparation_status === 'preparing' => ['Đang pha chế', 'primary'],
            $order->preparation_status === 'served' => ['Đã lên món', 'success'],
            default => ['Đang xử lý', 'secondary'],
        };

        $paymentMethodLabel = match ($order->payment_method) {
            'cash' => 'Tiền mặt',
            'vietqr' => 'VietQR',
            'pending_cash' => 'Tiền mặt (chưa thu)',
            default => 'Chờ thanh toán',
        };

        $isWaitingFood = $this->isOrderWaitingFood($order);
        $waitSince = $isWaitingFood ? $this->resolveOrderWaitSince($order) : null;
        $waitMinutes = $isWaitingFood ? $this->elapsedMinutes($waitSince) : 0;

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'queue_number' => $order->queue_number ? (int) $order->queue_number : null,
            'order_date_label' => ($order->order_date ?? $order->created_at)?->format('H:i'),
            'customer_name' => $order->customer?->name ?? 'Khách lẻ',
            'payment_method_label' => $paymentMethodLabel,
            'status_label' => $statusLabel,
            'status_tone' => $statusTone,
            'is_waiting_food' => $isWaitingFood,
            'wait_since_iso' => $waitSince?->toIso8601String(),
            'wait_minutes' => $waitMinutes,
            'wait_label' => $isWaitingFood ? $this->formatDurationLabel($waitMinutes) : null,
            'estimated_ready_label' => $order->estimated_ready_at?->format('H:i'),
            'final_amount' => (int) $order->final_amount,
            'print_url' => route('admin.orders.print', $order->id),
            'labels_url' => route('admin.orders.labels', $order->id),
            'items' => $order->items->map(static function ($item): array {
                return [
                    'product_name' => $item->product?->name ?? 'Món đã xóa',
                    'quantity' => (int) $item->quantity,
                    'price' => (int) $item->price,
                    'amount' => (int) $item->amount,
                    'note' => trim((string) ($item->note ?? '')),
                    'options' => $item->options->map(static fn ($opt): array => [
                        'group_name' => $opt->group_name,
                        'option_name' => $opt->option_name,
                        'extra_price' => (int) $opt->extra_price,
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    protected function isOrderWaitingFood(Order $order): bool
    {
        return $order->payment_status !== 'paid'
            || in_array($order->preparation_status, ['waiting', 'preparing'], true);
    }

    protected function resolveOrderWaitSince(Order $order): ?CarbonInterface
    {
        if ($order->payment_status === 'paid' && $order->payment?->payment_time) {
            return $order->payment->payment_time;
        }

        return $order->order_date ?? $order->created_at;
    }

    protected function elapsedMinutes(?CarbonInterface $since): int
    {
        if (! $since || $since->isFuture()) {
            return 0;
        }

        return max(0, (int) floor($since->diffInSeconds(now()) / 60));
    }

    protected function formatDurationLabel(int $minutes): string
    {
        if ($minutes < 1) {
            return '< 1 phút';
        }

        if ($minutes < 60) {
            return "{$minutes} phút";
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return $remainingMinutes > 0 ? "{$hours} giờ {$remainingMinutes} phút" : "{$hours} giờ";
    }
}
