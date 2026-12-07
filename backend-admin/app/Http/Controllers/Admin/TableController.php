<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    public function index(): View
    {
        $tables = DiningTable::with('activeOrder.user')->orderBy('table_number')->get();
        $reservations = Reservation::with('table')->orderByDesc('reservation_time')->limit(25)->get();

        return view('admin.tables.index', compact('tables', 'reservations'));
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
        $table->update(['status' => 'empty']);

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
}
