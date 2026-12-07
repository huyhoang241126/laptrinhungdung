<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    /**
     * GET /api/history/today
     * Lịch sử doanh thu và danh sách đơn hàng hôm nay của chính nhân viên đang đăng nhập.
     */
    public function today(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        $orders = Order::with(['table', 'user', 'customer', 'items.product', 'payment'])
            ->where('user_id', $user->id)
            ->whereDate('order_date', $today)
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get();

        $completedOrders = $orders->where('status', 'completed');
        $totalRevenue = (int) $completedOrders->sum('final_amount');
        $totalDiscount = (int) $completedOrders->sum('discount_amount');

        return response()->json([
            'data' => [
                'date' => $today,
                'staff' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'total_revenue' => $totalRevenue,
                'total_discount' => $totalDiscount,
                'total_orders' => $orders->count(),
                'completed_orders_count' => $completedOrders->count(),
                'pending_orders_count' => $orders->where('status', 'pending')->count(),
                'cancelled_orders_count' => $orders->where('status', 'cancelled')->count(),
                'orders' => OrderResource::collection($orders)->resolve(),
            ],
        ]);
    }
}

