@extends('admin.layouts.app')

@section('title', 'Thùng rác - Khách hàng')

@section('content')
@include('admin.partials.trash_tabs')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Khách hàng đã xóa mềm ({{ $customers->total() }})</span>
        <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Về Khách hàng
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Họ tên &amp; SĐT</th>
                    <th class="text-end">Số dư điểm</th>
                    <th class="text-center">Đơn hàng</th>
                    <th class="text-center">Giao dịch điểm</th>
                    <th class="text-center">Voucher</th>
                    <th>Thời điểm xóa</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $c->name }}</div>
                            <div class="small text-muted">{{ $c->phone }}</div>
                        </td>
                        <td class="text-end fw-bold">{{ $c->points }}</td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $c->orders_count }}</span></td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $c->point_transactions_count }}</span></td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $c->customer_vouchers_count }}</span></td>
                        <td class="small text-muted">{{ $c->deleted_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.customers.points', $c->id) }}" class="btn btn-sm btn-outline-dark" style="min-height: 44px; line-height: 2.2;">Sổ cái</a>
                            <form method="POST" action="{{ route('admin.customers.restore', $c->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success" style="min-height: 44px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Khôi phục
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.customers.force-destroy', $c->id) }}" class="d-inline" onsubmit="return confirm('Xóa vĩnh viễn khách hàng này? Thao tác không thể hoàn tác.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="min-height: 44px;">
                                    <i class="bi bi-x-octagon me-1"></i>Xóa vĩnh viễn
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-5 text-muted">Thùng rác khách hàng đang trống.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
        <div class="card-footer">{{ $customers->links() }}</div>
    @endif
</div>
@endsection

