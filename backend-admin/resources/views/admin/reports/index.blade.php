@extends('admin.layouts.app')

@section('title', 'Báo cáo Doanh thu Quản trị')

@section('content')
@php
    $summary = $report['summary'];
    $todayStr = now('Asia/Ho_Chi_Minh')->format('Y-m-d');
    $sevenDaysStr = now('Asia/Ho_Chi_Minh')->subDays(6)->format('Y-m-d');
    $thirtyDaysStr = now('Asia/Ho_Chi_Minh')->subDays(29)->format('Y-m-d');
    $monthStartStr = now('Asia/Ho_Chi_Minh')->startOfMonth()->format('Y-m-d');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Báo cáo Doanh thu Quản trị</h1>
        <p class="text-muted small mb-0">
            Phân tích doanh thu từ <strong>{{ $filters['from'] }}</strong> đến <strong>{{ $filters['to'] }}</strong>
            (Múi giờ <code>{{ $report['timezone'] }}</code> &bull; Tối đa 366 ngày).
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a
            href="{{ route('admin.reports.export', $filters) }}"
            class="btn btn-success rounded-pill px-3 fw-semibold"
        >
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Xuất CSV (Excel)
        </a>
    </div>
</div>

<!-- Định nghĩa doanh thu thống nhất với Dashboard -->
<div class="alert alert-info border-info-subtle shadow-sm py-2 px-3 small mb-4">
    <i class="bi bi-info-circle-fill me-1"></i>
    <strong>Định nghĩa doanh thu (thống nhất với Dashboard):</strong>
    Chỉ tính các đơn đã thanh toán (<code>payment_status = paid</code>) và không bị hủy (<code>status != cancelled</code>);
    loại trừ đơn chưa thanh toán (<code>unpaid</code> / <code>pending_verification</code>), đơn đã hủy (<code>cancelled</code>) và đơn đã hoàn tiền (<code>refunded</code>).
    Doanh thu tính theo tổng tiền snapshot đã lưu trên đơn (<code>final_amount</code>, <code>discount_amount</code>, <code>order_items.amount</code>), không tính lại theo giá thực đơn hiện tại.
</div>

<!-- Bộ lọc Báo cáo -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-2">
                <label for="reportFrom" class="form-label small fw-semibold mb-1">Từ ngày</label>
                <input type="date" id="reportFrom" name="from" class="form-control" value="{{ $filters['from'] }}" required>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="reportTo" class="form-label small fw-semibold mb-1">Đến ngày</label>
                <input type="date" id="reportTo" name="to" class="form-control" value="{{ $filters['to'] }}" required>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="reportPaymentMethod" class="form-label small fw-semibold mb-1">Phương thức thanh toán</label>
                <select id="reportPaymentMethod" name="payment_method" class="form-select">
                    <option value="all" {{ $filters['payment_method'] === 'all' ? 'selected' : '' }}>Tất cả phương thức</option>
                    <option value="vietqr" {{ $filters['payment_method'] === 'vietqr' ? 'selected' : '' }}>VietQR / Chuyển khoản</option>
                    <option value="cash" {{ $filters['payment_method'] === 'cash' ? 'selected' : '' }}>Tiền mặt</option>
                    <option value="voucher" {{ $filters['payment_method'] === 'voucher' ? 'selected' : '' }}>Voucher 0đ</option>
                    <option value="card" {{ $filters['payment_method'] === 'card' ? 'selected' : '' }}>Thẻ</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="reportOrderType" class="form-label small fw-semibold mb-1">Loại đơn</label>
                <select id="reportOrderType" name="order_type" class="form-select">
                    <option value="all" {{ $filters['order_type'] === 'all' ? 'selected' : '' }}>Tất cả</option>
                    <option value="dine_in" {{ $filters['order_type'] === 'dine_in' ? 'selected' : '' }}>Tại bàn</option>
                    <option value="takeaway" {{ $filters['order_type'] === 'takeaway' ? 'selected' : '' }}>Mang đi</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-coffee flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Lọc báo cáo
                </button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary" title="Đặt lại mặc định 7 ngày">
                    Mặc định
                </a>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top small">
            <span class="text-muted align-self-center me-1">Chọn nhanh:</span>
            <a class="btn btn-sm btn-outline-dark rounded-pill" href="{{ route('admin.reports.index', ['from' => $todayStr, 'to' => $todayStr, 'payment_method' => $filters['payment_method'], 'order_type' => $filters['order_type']]) }}">Hôm nay</a>
            <a class="btn btn-sm btn-outline-dark rounded-pill" href="{{ route('admin.reports.index', ['from' => $sevenDaysStr, 'to' => $todayStr, 'payment_method' => $filters['payment_method'], 'order_type' => $filters['order_type']]) }}">7 ngày gần nhất</a>
            <a class="btn btn-sm btn-outline-dark rounded-pill" href="{{ route('admin.reports.index', ['from' => $thirtyDaysStr, 'to' => $todayStr, 'payment_method' => $filters['payment_method'], 'order_type' => $filters['order_type']]) }}">30 ngày</a>
            <a class="btn btn-sm btn-outline-dark rounded-pill" href="{{ route('admin.reports.index', ['from' => $monthStartStr, 'to' => $todayStr, 'payment_method' => $filters['payment_method'], 'order_type' => $filters['order_type']]) }}">Tháng này</a>
        </div>
    </div>
</div>

<!-- 4 Thẻ KPI -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Tổng doanh thu</span>
                    <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-cash-coin"></i></span>
                </div>
                <div class="fs-3 fw-bold text-success">{{ number_format($summary['total_revenue'], 0, ',', '.') }} đ</div>
                <small class="text-muted">Giá trị gốc trước giảm: {{ number_format($summary['gross_revenue'], 0, ',', '.') }} đ</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Số đơn hợp lệ</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="bi bi-receipt"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ number_format($summary['orders_count'], 0, ',', '.') }}</div>
                <small class="text-muted">Đã loại đơn hủy, hoàn tiền &amp; chưa thu</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Giá trị đơn trung bình</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill"><i class="bi bi-graph-up"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ number_format($summary['average_order_value'], 0, ',', '.') }} đ</div>
                <small class="text-muted">Trung bình / 1 đơn hàng hợp lệ</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Tổng giảm giá</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-ticket-perforated"></i></span>
                </div>
                <div class="fs-3 fw-bold text-danger">{{ number_format($summary['total_discount'], 0, ',', '.') }} đ</div>
                <small class="text-muted">Từ Voucher: {{ number_format($summary['voucher_discount'], 0, ',', '.') }} đ</small>
            </div>
        </div>
    </div>
</div>

<!-- Biểu đồ Doanh thu theo ngày & Theo phương thức thanh toán -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-range me-2"></i>Doanh thu theo Ngày (VND)</span>
                <span class="badge bg-light text-dark border">Chart.js Offline</span>
            </div>
            <div class="card-body">
                <canvas id="dailyRevenueChart" height="115"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-pie-chart me-2"></i>Cơ cấu Thanh toán &amp; Loại đơn</span>
            </div>
            <div class="card-body">
                <canvas id="paymentMethodChart" height="170"></canvas>
                <hr class="my-3">
                <div class="d-flex flex-column gap-2 small">
                    @foreach($report['by_order_type'] as $typeRow)
                        <div class="d-flex justify-content-between">
                            <span>{{ $typeRow['label'] }} (<strong>{{ $typeRow['orders_count'] }}</strong> đơn)</span>
                            <strong>{{ number_format($typeRow['revenue'], 0, ',', '.') }} đ</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Biểu đồ Doanh thu theo khung giờ -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>Doanh thu theo Khung giờ (00:00 – 23:00 • {{ $report['timezone'] }})</span>
    </div>
    <div class="card-body">
        <canvas id="hourlyRevenueChart" height="85"></canvas>
    </div>
</div>

<!-- Top món bán chạy & Chi tiết theo ngày -->
<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-award me-2"></i>Top món bán chạy (giữ cả món đã xóa mềm)</span>
                <span class="badge bg-secondary-subtle text-secondary">Top {{ count($report['top_products']) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tên món</th>
                            <th class="text-end">SL bán</th>
                            <th class="text-end">Số đơn</th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['top_products'] as $idx => $item)
                            <tr>
                                <td class="fw-bold">{{ $idx + 1 }}</td>
                                <td>
                                    <span class="fw-semibold">{{ $item['product_name'] }}</span>
                                    @if($item['is_deleted'])
                                        <span class="badge bg-secondary ms-1">Đã xóa mềm</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold">{{ number_format($item['total_quantity'], 0, ',', '.') }}</td>
                                <td class="text-end text-muted">{{ number_format($item['orders_count'], 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">{{ number_format($item['total_revenue'], 0, ',', '.') }} đ</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Không có dữ liệu món bán trong khoảng thời gian đã chọn.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-table me-2"></i>Chi tiết Doanh thu theo Ngày</span>
                <span class="badge bg-secondary-subtle text-secondary">{{ count($report['daily']) }} ngày</span>
            </div>
            <div class="table-responsive" style="max-height: 460px;">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ngày</th>
                            <th class="text-end">Số đơn</th>
                            <th class="text-end">Giảm giá</th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['daily'] as $dayRow)
                            <tr>
                                <td class="fw-semibold">{{ $dayRow['label'] }}</td>
                                <td class="text-end">{{ number_format($dayRow['orders_count'], 0, ',', '.') }}</td>
                                <td class="text-end text-danger">{{ number_format($dayRow['discount_amount'], 0, ',', '.') }} đ</td>
                                <td class="text-end fw-bold text-success">{{ number_format($dayRow['revenue'], 0, ',', '.') }} đ</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Chưa có dữ liệu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;

        var dailyData = @json($report['daily']);
        var hourlyData = @json($report['hourly']);
        var paymentData = @json($report['by_payment_method']);

        var dailyCtx = document.getElementById('dailyRevenueChart');
        if (dailyCtx) {
            new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: dailyData.map(function (d) { return d.label; }),
                    datasets: [{
                        label: 'Doanh thu (VND)',
                        data: dailyData.map(function (d) { return d.revenue; }),
                        backgroundColor: 'rgba(111, 78, 55, 0.85)',
                        borderColor: '#4A3222',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        var paymentCtx = document.getElementById('paymentMethodChart');
        if (paymentCtx) {
            new Chart(paymentCtx, {
                type: 'doughnut',
                data: {
                    labels: paymentData.map(function (p) { return p.label; }),
                    datasets: [{
                        data: paymentData.map(function (p) { return p.revenue; }),
                        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#6c757d']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }

        var hourlyCtx = document.getElementById('hourlyRevenueChart');
        if (hourlyCtx) {
            new Chart(hourlyCtx, {
                type: 'line',
                data: {
                    labels: hourlyData.map(function (h) { return h.label; }),
                    datasets: [{
                        label: 'Doanh thu theo giờ (VND)',
                        data: hourlyData.map(function (h) { return h.revenue; }),
                        borderColor: '#C87D55',
                        backgroundColor: 'rgba(200, 125, 85, 0.18)',
                        tension: 0.25,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    })();
</script>
@endsection
