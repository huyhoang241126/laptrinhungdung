<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        // Bao gồm cả đơn trả trước đã paid lẫn đơn tại bàn đã completed, loại bỏ đơn đã hủy hoặc hoàn tiền
        $paidTodayQuery = Order::where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'refunded')
            ->whereDate('order_date', $today)
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                    ->orWhere('status', 'completed');
            });

        $todayPaidOrders = $paidTodayQuery->get();
        $todayRevenue = (int) $todayPaidOrders->sum('final_amount');
        $todayPaidCount = $todayPaidOrders->count();

        $waitingPrepCount = Order::whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->whereIn('preparation_status', ['waiting', 'preparing'])
            ->count();

        $awaitingVerifyCount = Order::whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'pending_verification')
            ->count();

        $totalTables = DiningTable::count();
        $occupiedTables = DiningTable::where('status', 'occupied')->count();
        $occupancyRate = $totalTables > 0
            ? round(($occupiedTables / $totalTables) * 100, 1)
            : 0;

        // Doanh thu 7 ngày qua cho biểu đồ Chart.js
        $chartLabels = [];
        $chartRevenues = [];
        $chartOrdersCount = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateStr = $date->toDateString();
            $chartLabels[] = $date->format('d/m');

            $dayPaidQuery = Order::where('status', '!=', 'cancelled')
                ->where('payment_status', '!=', 'refunded')
                ->whereDate('order_date', $dateStr)
                ->where(function ($q) {
                    $q->where('payment_status', 'paid')
                        ->orWhere('status', 'completed');
                });

            $chartRevenues[] = (int) (clone $dayPaidQuery)->sum('final_amount');
            $chartOrdersCount[] = (clone $dayPaidQuery)->count();
        }

        $stats = [
            'today_revenue' => $todayRevenue,
            'today_paid_orders' => $todayPaidCount,
            'waiting_prep_orders' => $waitingPrepCount,
            'awaiting_verify_orders' => $awaitingVerifyCount,
            'total_tables' => $totalTables,
            'occupied_tables' => $occupiedTables,
            'occupancy_rate' => $occupancyRate,
            'total_products' => Product::count(),
            'out_of_stock_products' => Product::where('status', 'out_of_stock')->count(),
            'total_staff' => User::where('role', 'staff')->count(),
            'active_staff' => User::where('role', 'staff')->where('status', 'active')->count(),
            'total_customers' => Customer::count(),
        ];

        $tables = DiningTable::with('activeOrder.user')
            ->orderBy('table_number')
            ->get();

        $recentOrders = Order::with(['table', 'user', 'barista', 'customer', 'payment'])
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard.index', compact(
            'stats',
            'chartLabels',
            'chartRevenues',
            'chartOrdersCount',
            'tables',
            'recentOrders'
        ));
    }
}
