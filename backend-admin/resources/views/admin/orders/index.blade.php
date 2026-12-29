@extends('admin.layouts.app')

@section('title', 'Quản trị Đơn hàng & Hóa đơn')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Quản trị Đơn hàng & Hóa đơn</h1>
        <p class="text-muted small mb-0">Tra cứu lịch sử đơn hàng, lọc theo ngày và in hóa đơn nhiệt khổ 80mm.</p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Tìm theo mã hóa đơn (HDYYYYMMDD-XXXX)...">
            </div>
            <div class="col-md-3">
                <input type="date" name="date" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="completed" @selected(request('status') === 'completed')>Đã thanh toán (Completed)</option>
                    <option value="pending" @selected(request('status') === 'pending')>Đang phục vụ (Pending)</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Đã hủy (Cancelled)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark w-100">Lọc</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Xóa</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã Hóa đơn</th>
                    <th>Thời gian</th>
                    <th>Bàn</th>
                    <th>Nhân viên</th>
                    <th>Khách hàng</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-end">Giảm giá</th>
                    <th class="text-end">Thành tiền</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td class="fw-bold">
                            {{ $o->order_code }}
                            @if($o->queue_number)
                                <span class="badge bg-light text-dark border ms-1">#{{ str_pad((string) $o->queue_number, 2, '0', STR_PAD_LEFT) }}</span>
                            @endif
                        </td>
                        <td>{{ $o->order_date?->format('H:i d/m/Y') }}</td>
                        <td>
                            @if(($o->order_type ?? 'dine_in') === 'takeaway')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Mang đi</span>
                            @elseif($o->table?->table_number)
                                Bàn {{ $o->table->table_number }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $o->barista?->name ?? $o->user?->name ?? '-' }}</td>
                        <td>{{ $o->customer?->name ?? 'Khách lẻ' }}</td>
                        <td class="text-end">{{ number_format($o->total_amount, 0, ',', '.') }} đ</td>
                        <td class="text-end text-danger">-{{ number_format($o->discount_amount, 0, ',', '.') }} đ</td>
                        <td class="text-end fw-bold text-success">{{ number_format($o->final_amount, 0, ',', '.') }} đ</td>
                        <td>
                            @if($o->payment_status === 'refunded')
                                <span class="badge bg-danger-subtle text-danger border border-danger">Đã hoàn tiền</span>
                            @elseif($o->status === 'completed')
                                <span class="badge bg-success-subtle text-success border border-success">Hoàn tất</span>
                            @elseif($o->status === 'pending')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Đang phục vụ</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Đã hủy</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $o->id) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                            <a href="{{ route('admin.orders.print', $o->id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="In hóa đơn nhiệt">
                                <i class="bi bi-printer"></i> In
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center py-4 text-muted">Không tìm thấy đơn hàng nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="card-footer">{{ $orders->links() }}</div>
    @endif
</div>
@endsection

