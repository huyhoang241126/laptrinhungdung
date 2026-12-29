@extends('admin.layouts.app')

@section('title', 'Bảng điều khiển Tổng quan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Bảng điều khiển Tổng quan</h1>
        <p class="text-muted small mb-0">Theo dõi doanh thu VietQR & tại quầy hôm nay, đơn chờ pha chế và biểu đồ 7 ngày qua.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.barista.index') }}" class="btn btn-warning rounded-pill px-3 fw-bold">
            <i class="bi bi-fire me-1"></i>Mở Màn hình Pha chế
            @if(($stats['waiting_prep_orders'] + $stats['awaiting_verify_orders']) > 0)
                <span class="badge bg-danger ms-1">{{ $stats['waiting_prep_orders'] + $stats['awaiting_verify_orders'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i>Thêm đồ uống
        </a>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Doanh thu Hôm nay</span>
                    <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-cash-stack"></i></span>
                </div>
                <div class="fs-3 fw-bold text-success">{{ number_format($stats['today_revenue'], 0, ',', '.') }} đ</div>
                <small class="text-muted">Đã thu tiền: <strong>{{ $stats['today_paid_orders'] }}</strong> đơn hôm nay</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Quầy Pha chế & VietQR</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-fire"></i></span>
                </div>
                <div class="fs-3 fw-bold text-danger">{{ $stats['waiting_prep_orders'] }} <small class="fs-6 fw-normal text-muted">đơn chờ làm</small></div>
                <small class="text-muted">Chờ duyệt CK VietQR: <strong>{{ $stats['awaiting_verify_orders'] }}</strong> đơn</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Tỷ lệ Lấp đầy Bàn</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill"><i class="bi bi-grid-3x3-gap"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ $stats['occupancy_rate'] }}%</div>
                <small class="text-muted">{{ $stats['occupied_tables'] }} / {{ $stats['total_tables'] }} bàn đang có khách</small>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Thực đơn & Thành viên</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill"><i class="bi bi-cup-hot"></i></span>
                </div>
                <div class="fs-3 fw-bold">{{ $stats['total_products'] }} <small class="fs-6 fw-normal text-muted">món</small></div>
                <small class="text-muted">Hết hàng: {{ $stats['out_of_stock_products'] }} &bull; Thành viên: {{ $stats['total_customers'] }}</small>
            </div>
        </div>
    </div>
</div>

<!-- Biểu đồ Doanh thu 7 ngày qua & Sơ đồ bàn nhanh -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line me-2"></i>Biểu đồ Doanh thu 7 ngày qua (VND)</span>
                <span class="badge bg-light text-dark border">Chart.js</span>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="115"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-grid me-2"></i>Trạng thái Sơ đồ Bàn</span>
                <a href="{{ route('admin.tables.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">In QR Bàn</a>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($tables as $t)
                        <div class="col-6">
                            <div class="p-2 rounded-3 border text-center {{ $t->status === 'occupied' ? 'bg-danger-subtle border-danger text-danger-emphasis' : 'bg-success-subtle border-success text-success-emphasis' }}">
                                <div class="fw-bold">Bàn {{ $t->table_number }}</div>
                                <small class="d-block">{{ $t->status === 'occupied' ? 'Có khách' : 'Trống' }} ({{ $t->capacity }} chỗ)</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Đơn hàng gần đây -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>Đơn hàng & Hóa đơn Gần đây</span>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary rounded-pill">Xem tất cả</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã HĐ</th>
                    <th>Bàn</th>
                    <th>Khách hàng</th>
                    <th>Thanh toán</th>
                    <th>Pha chế</th>
                    <th class="text-end">Thành tiền</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $o)
                    <tr>
                        <td class="fw-semibold">{{ $o->order_code }}</td>
                        <td>
                            @if(($o->order_type ?? 'dine_in') === 'takeaway')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Mang đi</span>
                            @elseif($o->table?->table_number)
                                Bàn {{ $o->table->table_number }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $o->customer?->name ?? 'Khách lẻ' }}</td>
                        <td>
                            @if($o->payment_status === 'paid' || $o->status === 'completed')
                                <span class="badge bg-success-subtle text-success border border-success">Đã thu tiền</span>
                            @elseif($o->payment_status === 'pending_verification')
                                <span class="badge bg-warning text-dark">Chờ duyệt CK</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Chưa thu</span>
                            @endif
                        </td>
                        <td>
                            @if($o->preparation_status === 'served' || $o->status === 'completed')
                                <span class="badge bg-success">Đã lên món</span>
                            @elseif($o->preparation_status === 'preparing')
                                <span class="badge bg-primary">Đang pha chế</span>
                            @elseif($o->status === 'cancelled')
                                <span class="badge bg-secondary">Đã hủy</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">Chờ pha chế</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold">{{ number_format($o->final_amount, 0, ',', '.') }} đ</td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $o->id) }}" class="btn btn-sm btn-outline-dark">Xem</a>
                            <a href="{{ route('admin.orders.print', $o->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="In Bill 80mm"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Chưa có đơn hàng nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/vendor/chart.umd.min.js') }}"></script>
<script>
    (function () {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Doanh thu (VND)',
                    data: @json($chartRevenues),
                    backgroundColor: 'rgba(111, 78, 55, 0.85)',
                    borderColor: '#4A3222',
                    borderWidth: 1,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    })();
</script>
@endsection
