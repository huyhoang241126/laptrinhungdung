<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const REPORT_TIMEZONE = 'Asia/Ho_Chi_Minh';

    public const MAX_RANGE_DAYS = 366;

    /**
     * @return array{from: string, to: string}
     */
    public static function defaultDateRange(): array
    {
        $today = CarbonImmutable::now(self::REPORT_TIMEZONE)->startOfDay();

        return [
            'from' => $today->subDays(6)->format('Y-m-d'),
            'to' => $today->format('Y-m-d'),
        ];
    }

    /**
     * Tổng hợp báo cáo doanh thu hoàn toàn bằng SQL GROUP BY (không lặp N+1),
     * thống nhất định nghĩa doanh thu với Dashboard (Order::scopeRevenueEligible)
     * và luôn quy đổi khung ngày/giờ theo múi giờ Asia/Ho_Chi_Minh.
     *
     * @param  array{from: string, to: string, payment_method: string, order_type: string}  $filters
     */
    public function buildReport(array $filters): array
    {
        $from = $filters['from'];
        $to = $filters['to'];
        $paymentMethod = $filters['payment_method'] ?? 'all';
        $orderType = $filters['order_type'] ?? 'all';

        $startLocal = CarbonImmutable::createFromFormat('Y-m-d', $from, self::REPORT_TIMEZONE)->startOfDay();
        $endLocal = CarbonImmutable::createFromFormat('Y-m-d', $to, self::REPORT_TIMEZONE)->endOfDay();

        $appTz = (string) config('app.timezone', self::REPORT_TIMEZONE);
        $startQuery = $startLocal->timezone($appTz)->format('Y-m-d H:i:s');
        $endQuery = $endLocal->timezone($appTz)->format('Y-m-d H:i:s');

        $appOffset = CarbonImmutable::now($appTz)->format('P');
        $reportOffset = '+07:00';
        $needsTzConvert = $appOffset !== $reportOffset;

        $dateTimeExpr = $needsTzConvert
            ? 'CONVERT_TZ(orders.order_date, ?, ?)'
            : 'orders.order_date';
        $exprBindings = $needsTzConvert ? [$appOffset, $reportOffset] : [];

        $baseQuery = fn (): Builder => $this->applyFilters(
            Order::query()->revenueEligible()->whereBetween('orders.order_date', [$startQuery, $endQuery]),
            $paymentMethod,
            $orderType
        );

        // 1. Tổng quan KPI (1 query SQL)
        $summaryRow = $baseQuery()
            ->selectRaw('
                COUNT(*) AS orders_count,
                COALESCE(SUM(orders.total_amount), 0) AS gross_revenue,
                COALESCE(SUM(orders.discount_amount), 0) AS total_discount,
                COALESCE(SUM(CASE WHEN orders.customer_voucher_id IS NOT NULL THEN orders.discount_amount ELSE 0 END), 0) AS voucher_discount,
                COALESCE(SUM(orders.final_amount), 0) AS total_revenue
            ')
            ->first();

        $ordersCount = (int) ($summaryRow->orders_count ?? 0);
        $totalRevenue = (int) ($summaryRow->total_revenue ?? 0);
        $grossRevenue = (int) ($summaryRow->gross_revenue ?? 0);
        $totalDiscount = (int) ($summaryRow->total_discount ?? 0);
        $voucherDiscount = (int) ($summaryRow->voucher_discount ?? 0);
        $averageOrderValue = $ordersCount > 0 ? (int) round($totalRevenue / $ordersCount) : 0;

        // 2. Theo phương thức thanh toán (1 query SQL GROUP BY)
        $paymentRows = $baseQuery()
            ->selectRaw('orders.payment_method AS method_key, COUNT(*) AS orders_count, COALESCE(SUM(orders.final_amount), 0) AS revenue')
            ->groupBy('orders.payment_method')
            ->get();

        $paymentBuckets = [
            'vietqr' => ['key' => 'vietqr', 'label' => 'VietQR / Chuyển khoản', 'orders_count' => 0, 'revenue' => 0],
            'cash' => ['key' => 'cash', 'label' => 'Tiền mặt', 'orders_count' => 0, 'revenue' => 0],
            'voucher' => ['key' => 'voucher', 'label' => 'Voucher 0đ', 'orders_count' => 0, 'revenue' => 0],
            'card' => ['key' => 'card', 'label' => 'Thẻ', 'orders_count' => 0, 'revenue' => 0],
        ];
        foreach ($paymentRows as $row) {
            $rawKey = (string) ($row->method_key ?? 'other');
            $bucketKey = $rawKey === 'transfer' ? 'vietqr' : $rawKey;
            if (! isset($paymentBuckets[$bucketKey])) {
                $paymentBuckets[$bucketKey] = [
                    'key' => $bucketKey,
                    'label' => strtoupper($bucketKey),
                    'orders_count' => 0,
                    'revenue' => 0,
                ];
            }
            $paymentBuckets[$bucketKey]['orders_count'] += (int) $row->orders_count;
            $paymentBuckets[$bucketKey]['revenue'] += (int) $row->revenue;
        }
        $byPaymentMethod = array_values(array_filter(
            $paymentBuckets,
            fn (array $item) => in_array($item['key'], ['vietqr', 'cash'], true) || $item['orders_count'] > 0
        ));

        // 3. Theo loại đơn Tại bàn / Mang đi (1 query SQL GROUP BY)
        $orderTypeRows = $baseQuery()
            ->selectRaw('orders.order_type AS type_key, COUNT(*) AS orders_count, COALESCE(SUM(orders.final_amount), 0) AS revenue')
            ->groupBy('orders.order_type')
            ->get()
            ->keyBy('type_key');

        $byOrderType = [
            [
                'key' => 'dine_in',
                'label' => 'Tại bàn',
                'orders_count' => (int) ($orderTypeRows->get('dine_in')->orders_count ?? 0),
                'revenue' => (int) ($orderTypeRows->get('dine_in')->revenue ?? 0),
            ],
            [
                'key' => 'takeaway',
                'label' => 'Mang đi',
                'orders_count' => (int) ($orderTypeRows->get('takeaway')->orders_count ?? 0),
                'revenue' => (int) ($orderTypeRows->get('takeaway')->revenue ?? 0),
            ],
        ];

        // 4. Doanh thu theo ngày (1 query SQL GROUP BY theo Asia/Ho_Chi_Minh)
        $dailyRows = $baseQuery()
            ->selectRaw("
                DATE({$dateTimeExpr}) AS report_date,
                COUNT(*) AS orders_count,
                COALESCE(SUM(orders.discount_amount), 0) AS discount_amount,
                COALESCE(SUM(orders.final_amount), 0) AS revenue
            ", $exprBindings)
            ->groupBy('report_date')
            ->orderBy('report_date')
            ->get()
            ->keyBy('report_date');

        $dailyBreakdown = [];
        for ($cursor = $startLocal; $cursor->lte($endLocal); $cursor = $cursor->addDay()) {
            $dateKey = $cursor->format('Y-m-d');
            $row = $dailyRows->get($dateKey);
            $dailyBreakdown[] = [
                'date' => $dateKey,
                'label' => $cursor->format('d/m/Y'),
                'orders_count' => (int) ($row->orders_count ?? 0),
                'discount_amount' => (int) ($row->discount_amount ?? 0),
                'revenue' => (int) ($row->revenue ?? 0),
            ];
        }

        // 5. Doanh thu theo giờ 00..23 (1 query SQL GROUP BY theo Asia/Ho_Chi_Minh)
        $hourlyRows = $baseQuery()
            ->selectRaw("
                HOUR({$dateTimeExpr}) AS report_hour,
                COUNT(*) AS orders_count,
                COALESCE(SUM(orders.final_amount), 0) AS revenue
            ", $exprBindings)
            ->groupBy('report_hour')
            ->orderBy('report_hour')
            ->get()
            ->keyBy(fn ($row) => (int) $row->report_hour);

        $hourlyBreakdown = [];
        for ($hour = 0; $hour <= 23; $hour++) {
            $row = $hourlyRows->get($hour);
            $hourlyBreakdown[] = [
                'hour' => $hour,
                'label' => sprintf('%02d:00', $hour),
                'orders_count' => (int) ($row->orders_count ?? 0),
                'revenue' => (int) ($row->revenue ?? 0),
            ];
        }

        // 6. Top món bán chạy (1 query SQL GROUP BY, giữ cả món đã xóa mềm qua LEFT JOIN không lọc deleted_at)
        $topProductsQuery = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereBetween('orders.order_date', [$startQuery, $endQuery])
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.payment_status', '!=', 'refunded')
            ->where(function ($q) {
                $q->where('orders.payment_status', 'paid')
                    ->orWhere('orders.status', 'completed');
            });

        $this->applyPaymentAndTypeFiltersOnQuery($topProductsQuery, $paymentMethod, $orderType);

        $topProducts = $topProductsQuery
            ->selectRaw('
                order_items.product_id AS product_id,
                products.name AS product_name,
                products.deleted_at AS product_deleted_at,
                COUNT(DISTINCT order_items.order_id) AS orders_count,
                COALESCE(SUM(order_items.quantity), 0) AS total_quantity,
                COALESCE(SUM(order_items.amount), 0) AS total_revenue
            ')
            ->groupBy('order_items.product_id', 'products.name', 'products.deleted_at')
            ->orderByDesc('total_quantity')
            ->orderByDesc('total_revenue')
            ->limit(20)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'product_name' => (string) ($row->product_name ?: "Món #{$row->product_id}"),
                'is_deleted' => $row->product_deleted_at !== null,
                'orders_count' => (int) $row->orders_count,
                'total_quantity' => (int) $row->total_quantity,
                'total_revenue' => (int) $row->total_revenue,
            ])
            ->all();

        return [
            'filters' => [
                'from' => $from,
                'to' => $to,
                'payment_method' => $paymentMethod,
                'order_type' => $orderType,
            ],
            'timezone' => self::REPORT_TIMEZONE,
            'summary' => [
                'orders_count' => $ordersCount,
                'gross_revenue' => $grossRevenue,
                'total_discount' => $totalDiscount,
                'voucher_discount' => $voucherDiscount,
                'total_revenue' => $totalRevenue,
                'average_order_value' => $averageOrderValue,
            ],
            'by_payment_method' => $byPaymentMethod,
            'by_order_type' => $byOrderType,
            'daily' => $dailyBreakdown,
            'hourly' => $hourlyBreakdown,
            'top_products' => $topProducts,
        ];
    }

    /**
     * Chống CSV Injection: bất kỳ ô nào bắt đầu bằng =, +, -, @, tab hoặc CR đều được thêm dấu nháy đơn phía trước.
     */
    public function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        if (preg_match('/^[\t\r ]*[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Ghi toàn bộ báo cáo ra stream CSV chuẩn UTF-8 kèm BOM để Microsoft Excel đọc đúng tiếng Việt.
     *
     * @param  resource  $handle
     */
    public function writeCsvReport($handle, array $report): void
    {
        fwrite($handle, "\xEF\xBB\xBF");

        $writeRow = function (array $cells) use ($handle): void {
            $safe = array_map(fn ($cell) => $this->sanitizeCsvCell($cell), $cells);
            fputcsv($handle, $safe);
        };

        $filters = $report['filters'];
        $summary = $report['summary'];

        $writeRow(['BÁO CÁO DOANH THU QUẢN TRỊ — COFFEE SHOP QR POS']);
        $writeRow(['Khoảng ngày', "{$filters['from']} đến {$filters['to']}", 'Múi giờ', $report['timezone']]);
        $writeRow(['Lọc thanh toán', $filters['payment_method'], 'Lọc loại đơn', $filters['order_type']]);
        $writeRow(['Định nghĩa doanh thu', 'Chỉ tính đơn đã thanh toán (paid) hoặc hoàn tất (completed); loại trừ unpaid, cancelled, refunded; tính theo tổng tiền snapshot đã lưu trên đơn.']);
        $writeRow([]);

        $writeRow(['I. TỔNG QUAN KPI']);
        $writeRow(['Chỉ tiêu', 'Giá trị']);
        $writeRow(['Số đơn hợp lệ', $summary['orders_count']]);
        $writeRow(['Tổng doanh thu (VND)', $summary['total_revenue']]);
        $writeRow(['Giá trị đơn trung bình (VND)', $summary['average_order_value']]);
        $writeRow(['Tổng giảm giá (VND)', $summary['total_discount']]);
        $writeRow(['Trong đó giảm giá Voucher (VND)', $summary['voucher_discount']]);
        $writeRow([]);

        $writeRow(['II. THEO PHƯƠNG THỨC THANH TOÁN']);
        $writeRow(['Phương thức', 'Số đơn', 'Doanh thu (VND)']);
        foreach ($report['by_payment_method'] as $row) {
            $writeRow([$row['label'], $row['orders_count'], $row['revenue']]);
        }
        $writeRow([]);

        $writeRow(['III. THEO LOẠI ĐƠN']);
        $writeRow(['Loại đơn', 'Số đơn', 'Doanh thu (VND)']);
        foreach ($report['by_order_type'] as $row) {
            $writeRow([$row['label'], $row['orders_count'], $row['revenue']]);
        }
        $writeRow([]);

        $writeRow(['IV. DOANH THU THEO NGÀY']);
        $writeRow(['Ngày', 'Số đơn', 'Giảm giá (VND)', 'Doanh thu (VND)']);
        foreach ($report['daily'] as $row) {
            $writeRow([$row['date'], $row['orders_count'], $row['discount_amount'], $row['revenue']]);
        }
        $writeRow([]);

        $writeRow(['V. DOANH THU THEO KHUNG GIỜ (00:00 - 23:00)']);
        $writeRow(['Khung giờ', 'Số đơn', 'Doanh thu (VND)']);
        foreach ($report['hourly'] as $row) {
            $writeRow([$row['label'], $row['orders_count'], $row['revenue']]);
        }
        $writeRow([]);

        $writeRow(['VI. TOP MÓN BÁN CHẠY']);
        $writeRow(['Hạng', 'Tên món', 'Trạng thái món', 'Số đơn chứa món', 'Số lượng bán', 'Doanh thu món (VND)']);
        foreach ($report['top_products'] as $idx => $row) {
            $writeRow([
                $idx + 1,
                $row['product_name'],
                $row['is_deleted'] ? 'Đã xóa mềm' : 'Đang kinh doanh',
                $row['orders_count'],
                $row['total_quantity'],
                $row['total_revenue'],
            ]);
        }
    }

    protected function applyFilters(Builder $query, string $paymentMethod, string $orderType): Builder
    {
        $this->applyPaymentAndTypeFiltersOnQuery($query->getQuery(), $paymentMethod, $orderType);

        return $query;
    }

    protected function applyPaymentAndTypeFiltersOnQuery(object $query, string $paymentMethod, string $orderType): void
    {
        if ($paymentMethod === 'vietqr') {
            $query->whereIn('orders.payment_method', ['vietqr', 'transfer']);
        } elseif (in_array($paymentMethod, ['cash', 'voucher', 'card'], true)) {
            $query->where('orders.payment_method', $paymentMethod);
        }

        if (in_array($orderType, ['dine_in', 'takeaway'], true)) {
            $query->where('orders.order_type', $orderType);
        }
    }
}
