<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReservationController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * GET /api/reservations
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Reservation::with('table')->orderBy('reservation_time');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('date')) {
            $query->whereDate('reservation_time', (string) $request->input('date'));
        }

        return ReservationResource::collection($query->get());
    }

    /**
     * POST /api/reservations
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:15'],
            'guest_count' => ['required', 'integer', 'min:1'],
            'table_id' => ['required', 'integer', 'exists:dining_tables,id'],
            'reservation_time' => ['required', 'date'],
        ], [
            'customer_name.required' => 'Vui lòng nhập tên khách đặt bàn.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại khách đặt bàn.',
            'guest_count.required' => 'Vui lòng nhập số lượng khách.',
            'table_id.exists' => 'Bàn được chọn không tồn tại.',
            'reservation_time.required' => 'Vui lòng chọn thời gian đặt bàn.',
        ]);

        $reservation = Reservation::create([
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'guest_count' => $validated['guest_count'],
            'table_id' => $validated['table_id'],
            'reservation_time' => $validated['reservation_time'],
            'status' => 'confirmed',
        ]);

        return response()->json([
            'message' => 'Tạo lịch đặt bàn thành công.',
            'data' => new ReservationResource($reservation->load('table')),
        ], 201);
    }

    /**
     * PATCH /api/reservations/{id}/status & PUT /api/reservations/{id}
     * Khi đổi trạng thái sang 'completed', hệ thống tự động gọi OrderService::open để tạo đơn hàng mới và chuyển bàn sang 'occupied'.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $reservation = Reservation::with('table')->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,cancelled,completed'],
        ], [
            'status.required' => 'Vui lòng chọn trạng thái đặt bàn.',
            'status.in' => 'Trạng thái đặt bàn không hợp lệ.',
        ]);

        if ($validated['status'] === 'completed') {
            $result = $this->orderService->completeReservation($reservation, $request->user());

            return response()->json([
                'message' => 'Khách đã nhận bàn: Đã tự động mở bàn và tạo đơn hàng mới.',
                'data' => [
                    'reservation' => new ReservationResource($result['reservation']),
                    'order' => new OrderResource($result['order']),
                ],
            ]);
        }

        $reservation->update(['status' => $validated['status']]);

        return response()->json([
            'message' => 'Đã cập nhật trạng thái đặt bàn.',
            'data' => [
                'reservation' => new ReservationResource($reservation->fresh('table')),
                'order' => null,
            ],
        ]);
    }
}

