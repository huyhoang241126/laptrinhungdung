@extends('admin.layouts.app')

@section('title', 'Thùng rác - Voucher')

@section('content')
@include('admin.partials.trash_tabs')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Voucher đã xóa mềm ({{ $vouchers->count() }})</span>
        <a href="{{ route('admin.vouchers.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Về Kho Voucher
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã Code</th>
                    <th>Tên chương trình</th>
                    <th>Loại ưu đãi</th>
                    <th class="text-end">Điểm cần đổi</th>
                    <th class="text-center">Lượt đã đổi</th>
                    <th>Thời điểm xóa</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $v)
                    <tr>
                        <td><code class="fw-bold fs-6 text-dark">{{ $v->code }}</code></td>
                        <td class="fw-semibold">{{ $v->name }}</td>
                        <td>
                            @if($v->type === 'fixed')
                                Giảm {{ number_format($v->discount_value, 0, ',', '.') }}đ
                            @elseif($v->type === 'percent')
                                Giảm {{ $v->discount_value }}%
                            @else
                                Món tặng: {{ $v->freeProduct?->name ?? 'Không rõ' }}
                            @endif
                        </td>
                        <td class="text-end">{{ $v->points_required }} điểm</td>
                        <td class="text-center">
                            <span class="badge {{ $v->customer_vouchers_count > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-dark border' }}">{{ $v->customer_vouchers_count }}</span>
                        </td>
                        <td class="small text-muted">{{ $v->deleted_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.vouchers.restore', $v->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success" style="min-height: 44px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Khôi phục
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.vouchers.force-destroy', $v->id) }}" class="d-inline" onsubmit="return confirm('Xóa vĩnh viễn voucher này? Thao tác không thể hoàn tác.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="min-height: 44px;">
                                    <i class="bi bi-x-octagon me-1"></i>Xóa vĩnh viễn
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">Thùng rác voucher đang trống.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

