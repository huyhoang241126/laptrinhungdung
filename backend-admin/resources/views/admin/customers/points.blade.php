@extends('admin.layouts.app')

@section('title', 'Lịch sử Điểm Thành viên - ' . $customer->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.customers.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách thành viên
    </a>
    <span class="badge {{ $ledgerSum === (int) $customer->points ? 'bg-success' : 'bg-danger' }}">
        Đối soát sổ cái: SUM = {{ $ledgerSum }} điểm / Số dư = {{ $customer->points }} điểm
    </span>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card mb-3">
            <div class="card-header fw-bold">Hồ sơ Loyalty: {{ $customer->name }}</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Số điện thoại:</span>
                    <strong>{{ $customer->phone }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Ngày sinh:</span>
                    <span>{{ $customer->birthday ? $customer->birthday->format('d/m/Y') : 'Chưa cập nhật' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Hạng thành viên:</span>
                    <span class="badge bg-warning text-dark">Hạng {{ $tierInfo['name'] }} (x{{ $tierInfo['multiplier'] }})</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Điểm trọn đời (Lifetime):</span>
                    <strong>{{ $customer->lifetime_points }} điểm</strong>
                </div>
                <div class="d-flex justify-content-between fs-5 fw-bold text-success">
                    <span>Số dư khả dụng:</span>
                    <span>{{ $customer->points }} điểm</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header fw-bold">Điều chỉnh Số dư Điểm (Admin)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="name" value="{{ $customer->name }}">
                    <input type="hidden" name="phone" value="{{ $customer->phone }}">

                    <div class="mb-3">
                        <label for="adjustCustomerPoints" class="form-label fw-semibold">Số dư điểm mới <span class="text-danger">*</span></label>
                        <input type="number" id="adjustCustomerPoints" name="points" class="form-control fw-bold" min="0" value="{{ old('points', $customer->points) }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="adjustCustomerPointsReason" class="form-label fw-semibold">Lý do điều chỉnh <span class="text-danger">*</span></label>
                        <input type="text" id="adjustCustomerPointsReason" name="points_reason" class="form-control" value="{{ old('points_reason') }}" placeholder="Bắt buộc nhập lý do rõ ràng..." required>
                    </div>
                    <button type="submit" class="btn btn-coffee w-100">Ghi nhận điều chỉnh</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header fw-bold">Sổ cái Lịch sử Biến động Điểm (<code>point_transactions</code>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Loại giao dịch</th>
                            <th class="text-end">Biến động</th>
                            <th class="text-end">Số dư sau GD</th>
                            <th>Tham chiếu / Lý do</th>
                            <th>Thực hiện bởi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="small">{{ $tx->created_at?->format('H:i:s d/m/Y') }}</td>
                                <td>
                                    @if($tx->type === 'earn')
                                        <span class="badge bg-success-subtle text-success border border-success">Tích điểm</span>
                                    @elseif($tx->type === 'redeem')
                                        <span class="badge bg-primary-subtle text-primary border border-primary">Đổi quà</span>
                                    @elseif($tx->type === 'refund')
                                        <span class="badge bg-danger-subtle text-danger border border-danger">Hoàn đơn</span>
                                    @elseif($tx->type === 'admin_adjust')
                                        <span class="badge bg-warning-subtle text-dark border border-warning">Điều chỉnh</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Hết hạn</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold {{ $tx->points >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $tx->points > 0 ? '+' . $tx->points : $tx->points }}
                                </td>
                                <td class="text-end fw-semibold">{{ $tx->balance_after }}</td>
                                <td class="small">
                                    <div>{{ $tx->note }}</div>
                                    @if($tx->order)
                                        <a href="{{ route('admin.orders.show', $tx->order->id) }}" class="text-decoration-none">Đơn: {{ $tx->order->order_code }}</a>
                                    @endif
                                    @if($tx->voucher)
                                        <span class="text-muted">Mã: <code>{{ $tx->voucher->code }}</code></span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $tx->creator?->name ?? 'Hệ thống' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Khách hàng này chưa có giao dịch biến động điểm nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="card-footer">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

