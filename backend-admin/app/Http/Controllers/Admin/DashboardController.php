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
        $reportTz = 'Asia/Ho_Chi_Minh';
        $appTz = (string) config('app.timezone', $reportTz);
        $nowLocal = now($reportTz);
        $todayStart = $nowLocal->copy()->startOfDay()->timezone($appTz);
        $todayEnd = $nowLocal->copy()->endOfDay()->timezone($appTz);

        // Thống nhất định nghĩa doanh thu với /project/reports qua scopeRevenueEligible()
        $paidTodayQuery = Order::revenueEligible()
            ->whereBetween('order_date', [$todayStart, $todayEnd]);

        $todayRevenue = (int) (clone $paidTodayQuery)->sum('final_amount');
        $todayPaidCount = (clone $paidTodayQuery)->count();

        $waitingPrepCount = Order::whereBetween('order_date', [$todayStart, $todayEnd])
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->whereIn('preparation_status', ['waiting', 'preparing'])
            ->count();

        $awaitingVerifyCount = Order::whereBetween('order_date', [$todayStart, $todayEnd])
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'pending_verification')
            ->count();

        $totalTables = DiningTable::count();
        $occupiedTables = DiningTable::where('status', 'occupied')->count();
        $occupancyRate = $totalTables > 0
            ? round(($occupiedTables / $totalTables) * 100, 1)
            : 0;

        // Doanh thu 7 ngày qua theo múi giờ Asia/Ho_Chi_Minh cho biểu đồ Chart.js
        $chartLabels = [];
        $chartRevenues = [];
        $chartOrdersCount = [];

        for ($i = 6; $i >= 0; $i--) {
            $dateLocal = $nowLocal->copy()->subDays($i);
            $dayStart = $dateLocal->copy()->startOfDay()->timezone($appTz);
            $dayEnd = $dateLocal->copy()->endOfDay()->timezone($appTz);
            $chartLabels[] = $dateLocal->format('d/m');

            $dayPaidQuery = Order::revenueEligible()
                ->whereBetween('order_date', [$dayStart, $dayEnd]);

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
