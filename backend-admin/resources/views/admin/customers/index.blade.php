@extends('admin.layouts.app')

@section('title', 'Quản trị Khách hàng Thành viên & Hạng Loyalty')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Khách hàng Thành viên & Hạng Loyalty</h1>
        <p class="text-muted small mb-0">Mọi điều chỉnh điểm bắt buộc nhập lý do và tự động ghi vào sổ cái <code>point_transactions</code>.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.customers.trash') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i>Thùng rác ({{ \App\Models\Customer::onlyTrashed()->count() }})
        </a>
        <button class="btn btn-outline-dark rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#loyaltySettingsCollapse">
            <i class="bi bi-award me-1"></i>Cấu hình Hạng & Hệ số nhân điểm
        </button>
    </div>
</div>

<div class="collapse mb-4" id="loyaltySettingsCollapse">
    <div class="card border-warning">
        <div class="card-header bg-warning-subtle text-dark fw-bold">
            Cấu hình Ngưỡng Hạng Thành Viên (Đồng / Bạc / Vàng) & Quà Sinh Nhật
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.customers.loyalty-settings') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Ngưỡng Bạc (điểm)</label>
                    <input type="number" name="tier_silver_min_points" class="form-control form-control-sm" value="{{ $loyaltySettings['tier_silver_min_points'] }}" min="10" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Ngưỡng Vàng (điểm)</label>
                    <input type="number" name="tier_gold_min_points" class="form-control form-control-sm" value="{{ $loyaltySettings['tier_gold_min_points'] }}" min="20" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">HS Đồng</label>
                    <input type="number" step="0.1" name="tier_bronze_multiplier" class="form-control form-control-sm" value="{{ $loyaltySettings['tier_bronze_multiplier'] }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">HS Bạc</label>
                    <input type="number" step="0.1" name="tier_silver_multiplier" class="form-control form-control-sm" value="{{ $loyaltySettings['tier_silver_multiplier'] }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">HS Vàng</label>
                    <input type="number" step="0.1" name="tier_gold_multiplier" class="form-control form-control-sm" value="{{ $loyaltySettings['tier_gold_multiplier'] }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Mã quà sinh nhật</label>
                    <input type="text" name="birthday_voucher_code" class="form-control form-control-sm text-uppercase" value="{{ $loyaltySettings['birthday_voucher_code'] }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">Hạn (ngày)</label>
                    <input type="number" name="birthday_voucher_valid_days" class="form-control form-control-sm" value="{{ $loyaltySettings['birthday_voucher_valid_days'] }}" min="1" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-coffee w-100">Lưu cấu hình</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-xl-4">
        <div class="card">
            <div class="card-header">Thêm Khách hàng Thành viên</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.customers.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Ngày sinh</label>
                            <input type="date" name="birthday" class="form-control" value="{{ old('birthday') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mật khẩu khởi tạo</label>
                        <input type="text" name="password" class="form-control" value="123456">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Điểm ban đầu</label>
                            <input type="number" name="points" class="form-control" min="0" value="{{ old('points', 0) }}" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Lý do cấp điểm (nếu &gt; 0)</label>
                            <input type="text" name="points_reason" class="form-control" value="{{ old('points_reason') }}" placeholder="VD: Quà mở thẻ VIP">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-coffee w-100">Thêm thành viên</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Danh sách Thành viên</span>
                <form method="GET" action="{{ route('admin.customers.index') }}" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Tìm tên hoặc SĐT...">
                    <button type="submit" class="btn btn-sm btn-dark">Tìm</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Hạng & Điểm trọn đời</th>
                            <th>Thông tin & Điều chỉnh Điểm (Bắt buộc nhập lý do khi sửa điểm)</th>
                            <th class="text-end">Sổ cái / Khóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $c)
                            @php
                                $tier = $loyaltyService->resolveTierInfo((int) $c->lifetime_points);
                                $tierBadgeClass = match($tier['code']) {
                                    'gold' => 'bg-warning text-dark border border-warning',
                                    'silver' => 'bg-secondary-subtle text-dark border border-secondary',
                                    default => 'bg-light text-dark border',
                                };
                            @endphp
                            <tr>
                                <td style="min-width: 145px;">
                                    <span class="badge {{ $tierBadgeClass }} mb-1">
                                        Hạng {{ $tier['name'] }} (x{{ $tier['multiplier'] }})
                                    </span>
                                    <div class="small text-muted">Trọn đời: <strong>{{ $c->lifetime_points }}</strong> đ</div>
                                    @if($c->birthday)
                                        <div class="small text-muted">SN: {{ $c->birthday->format('d/m/Y') }}</div>
                                    @endif
                                    @if($c->status === 'locked')
                                        <span class="badge bg-danger-subtle text-danger mt-1">Đã khóa</span>
                                    @endif
                                </td>
                                <td style="min-width: 340px;">
                                    <form method="POST" action="{{ route('admin.customers.update', $c->id) }}" class="d-flex flex-column gap-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="text" name="name" class="form-control form-control-sm fw-semibold" style="flex: 1 1 160px;" value="{{ $c->name }}" placeholder="Họ và tên" required>
                                            <input type="text" name="phone" class="form-control form-control-sm" style="width: 128px; flex: 0 0 128px;" value="{{ $c->phone }}" placeholder="Số điện thoại" required>
                                            <input type="number" name="points" class="form-control form-control-sm text-end fw-bold text-success" style="width: 86px; flex: 0 0 86px;" min="0" value="{{ $c->points }}" required title="Số dư điểm khả dụng">
                                        </div>
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="text" name="points_reason" class="form-control form-control-sm" placeholder="Nhập lý do nếu điều chỉnh số điểm...">
                                            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap px-3 flex-shrink-0">
                                                <i class="bi bi-check2 me-1"></i>Lưu
                                            </button>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end" style="width: 1%; white-space: nowrap;">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                        <a href="{{ route('admin.customers.points', $c->id) }}" class="btn btn-sm btn-outline-dark text-nowrap" title="Xem sổ cái lịch sử điểm">
                                            Lịch sử điểm
                                        </a>
                                        <form method="POST" action="{{ route('admin.customers.toggle-lock', $c->id) }}" class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $c->status === 'locked' ? 'btn-outline-success' : 'btn-outline-warning text-dark' }}" title="{{ $c->status === 'locked' ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}">
                                                <i class="bi {{ $c->status === 'locked' ? 'bi-unlock' : 'bi-lock' }}"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.customers.destroy', $c->id) }}" class="m-0" onsubmit="return confirm('Chuyển khách hàng này vào thùng rác? Phiên đăng nhập Mobile sẽ bị thu hồi, đơn hàng và sổ cái điểm vẫn được giữ.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Chuyển vào thùng rác">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted">Chưa có khách hàng thành viên.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($customers->hasPages())
                <div class="card-footer">{{ $customers->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
