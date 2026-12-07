@extends('admin.layouts.app')

@section('title', 'Quản lý Voucher & Kho Đổi Thưởng')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Kho Voucher & Đổi Thưởng Loyalty</h1>
        <p class="text-muted small mb-0">Quản lý gói ưu đãi, thời hạn hiệu lực và giới hạn số lượt phát hành.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.vouchers.trash') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i>Thùng rác ({{ \App\Models\Voucher::onlyTrashed()->count() }})
        </a>
        <a href="{{ route('admin.vouchers.create') }}" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i>Tạo gói Voucher mới
        </a>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Mã Code</th>
                    <th>Tên chương trình & Thời hạn</th>
                    <th>Loại ưu đãi</th>
                    <th class="text-end">Điểm cần đổi</th>
                    <th class="text-center">Giới hạn & Đã đổi</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $v)
                    <tr>
                        <td><code class="fw-bold fs-6 text-dark">{{ $v->code }}</code></td>
                        <td>
                            <div class="fw-semibold">{{ $v->name }}</div>
                            <div class="small text-muted">
                                Đơn tối thiểu: {{ number_format($v->min_order_amount, 0, ',', '.') }} đ
                                @if($v->valid_days)
                                    &bull; Hiệu lực: {{ $v->valid_days }} ngày sau đổi
                                @endif
                                @if($v->expires_at)
                                    &bull; Hết hạn: {{ $v->expires_at->format('d/m/Y H:i') }}
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($v->type === 'fixed')
                                <span class="badge bg-primary-subtle text-primary border border-primary">
                                    Giảm {{ number_format($v->discount_value, 0, ',', '.') }}đ
                                </span>
                            @elseif($v->type === 'percent')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">
                                    Giảm {{ $v->discount_value }}% {{ $v->max_discount ? '(Tối đa '.number_format($v->max_discount, 0, ',', '.').'đ)' : '' }}
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success">
                                    Món Free: {{ $v->freeProduct?->name ?? 'N/A' }}
                                </span>
                            @endif
                        </td>
                        <td class="text-end fw-bold text-danger">{{ $v->points_required }} điểm</td>
                        <td class="text-center small">
                            <span class="badge bg-light text-dark border">
                                {{ $v->customer_vouchers_count }}{{ $v->usage_limit_total ? ' / ' . $v->usage_limit_total : '' }} lượt
                            </span>
                            @if($v->per_customer_limit)
                                <div class="text-muted mt-1">Tối đa {{ $v->per_customer_limit }}/khách</div>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.vouchers.toggle', $v->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm rounded-pill {{ $v->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                    {{ $v->is_active ? 'Đang mở' : 'Tạm ngưng' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.vouchers.edit', $v->id) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                            <form method="POST" action="{{ route('admin.vouchers.destroy', $v->id) }}" class="d-inline" onsubmit="return confirm('Chuyển voucher {{ $v->code }} vào thùng rác?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có gói voucher nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
