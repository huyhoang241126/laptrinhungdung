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
                    <label for="tierSilverMinPoints" class="form-label small fw-semibold">Ngưỡng Bạc (điểm)</label>
                    <input type="number" id="tierSilverMinPoints" name="tier_silver_min_points" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['tier_silver_min_points'] }}" min="10" required>
                </div>
                <div class="col-md-2">
                    <label for="tierGoldMinPoints" class="form-label small fw-semibold">Ngưỡng Vàng (điểm)</label>
                    <input type="number" id="tierGoldMinPoints" name="tier_gold_min_points" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['tier_gold_min_points'] }}" min="20" required>
                </div>
                <div class="col-md-1">
                    <label for="tierBronzeMultiplier" class="form-label small fw-semibold">HS Đồng</label>
                    <input type="number" id="tierBronzeMultiplier" step="0.1" name="tier_bronze_multiplier" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['tier_bronze_multiplier'] }}" required>
                </div>
                <div class="col-md-1">
                    <label for="tierSilverMultiplier" class="form-label small fw-semibold">HS Bạc</label>
                    <input type="number" id="tierSilverMultiplier" step="0.1" name="tier_silver_multiplier" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['tier_silver_multiplier'] }}" required>
                </div>
                <div class="col-md-1">
                    <label for="tierGoldMultiplier" class="form-label small fw-semibold">HS Vàng</label>
                    <input type="number" id="tierGoldMultiplier" step="0.1" name="tier_gold_multiplier" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['tier_gold_multiplier'] }}" required>
                </div>
                <div class="col-md-2">
                    <label for="birthdayVoucherCode" class="form-label small fw-semibold">Mã quà sinh nhật</label>
                    <input type="text" id="birthdayVoucherCode" name="birthday_voucher_code" class="form-control form-control-sm text-uppercase" autocomplete="off" value="{{ $loyaltySettings['birthday_voucher_code'] }}" required>
                </div>
                <div class="col-md-1">
                    <label for="birthdayVoucherValidDays" class="form-label small fw-semibold">Hạn (ngày)</label>
                    <input type="number" id="birthdayVoucherValidDays" name="birthday_voucher_valid_days" class="form-control form-control-sm" autocomplete="off" value="{{ $loyaltySettings['birthday_voucher_valid_days'] }}" min="1" required>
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
                        <label for="newCustomerName" class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" id="newCustomerName" name="name" class="form-control" autocomplete="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="newCustomerPhone" class="form-label fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="text" id="newCustomerPhone" name="phone" class="form-control" autocomplete="tel" value="{{ old('phone') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="newCustomerBirthday" class="form-label fw-semibold">Ngày sinh</label>
                            <input type="date" id="newCustomerBirthday" name="birthday" class="form-control" autocomplete="bday" value="{{ old('birthday') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="newCustomerPassword" class="form-label fw-semibold">Mật khẩu khởi tạo</label>
                        <input type="text" id="newCustomerPassword" name="password" class="form-control" autocomplete="new-password" value="123456">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label for="newCustomerPoints" class="form-label fw-semibold">Điểm ban đầu</label>
                            <input type="number" id="newCustomerPoints" name="points" class="form-control" autocomplete="off" min="0" value="{{ old('points', 0) }}" required>
                        </div>
                        <div class="col-md-7">
                            <label for="newCustomerPointsReason" class="form-label fw-semibold">Lý do cấp điểm (nếu &gt; 0)</label>
                            <input type="text" id="newCustomerPointsReason" name="points_reason" class="form-control" autocomplete="off" value="{{ old('points_reason') }}" placeholder="VD: Quà mở thẻ VIP">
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
                    <input type="text" name="search" class="form-control form-control-sm" aria-label="Tìm tên hoặc số điện thoại thành viên" autocomplete="off" value="{{ request('search') }}" placeholder="Tìm tên hoặc SĐT...">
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
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning mt-1 {{ $c->must_change_password ? '' : 'd-none' }}" data-must-change-badge="{{ $c->id }}">
                                        Cần đổi MK
                                    </span>
                                </td>
                                <td style="min-width: 340px;">
                                    <form method="POST" action="{{ route('admin.customers.update', $c->id) }}" class="d-flex flex-column gap-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="text" name="name" class="form-control form-control-sm fw-semibold" style="flex: 1 1 160px;" aria-label="Họ và tên khách hàng" autocomplete="name" value="{{ $c->name }}" placeholder="Họ và tên" required>
                                            <input type="text" name="phone" class="form-control form-control-sm" style="width: 128px; flex: 0 0 128px;" aria-label="Số điện thoại khách hàng" autocomplete="tel" value="{{ $c->phone }}" placeholder="Số điện thoại" required>
                                            <input type="number" name="points" class="form-control form-control-sm text-end fw-bold text-success" style="width: 86px; flex: 0 0 86px;" aria-label="Số dư điểm khả dụng" autocomplete="off" min="0" value="{{ $c->points }}" required title="Số dư điểm khả dụng">
                                        </div>
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="text" name="points_reason" class="form-control form-control-sm" aria-label="Lý do điều chỉnh số điểm" autocomplete="off" placeholder="Nhập lý do nếu điều chỉnh số điểm...">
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
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary text-nowrap js-issue-temp-password"
                                            data-url="{{ route('admin.customers.temporary-password', $c->id) }}"
                                            data-customer-id="{{ $c->id }}"
                                            data-customer-name="{{ $c->name }}"
                                            data-customer-phone="{{ $c->phone }}"
                                            title="Cấp mật khẩu tạm một lần"
                                        >
                                            <i class="bi bi-key me-1"></i>Cấp MK tạm
                                        </button>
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

<!-- Modal hiển thị Mật khẩu tạm 1 lần duy nhất -->
<div class="modal fade" id="temporaryPasswordModal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="temporaryPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning-subtle">
                <h5 class="modal-title fw-bold" id="temporaryPasswordModalLabel">
                    <i class="bi bi-key-fill me-2 text-warning-emphasis"></i>Mật khẩu tạm (hiển thị 1 lần)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    Khách hàng: <strong id="tempPwdCustomerName">-</strong> (<code id="tempPwdCustomerPhone">-</code>)
                </p>
                <div class="p-3 rounded-3 border bg-body-secondary d-flex align-items-center justify-content-between gap-2 mb-3">
                    <code id="tempPwdValue" class="fs-4 fw-bold text-primary user-select-all">--------</code>
                    <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" id="copyTempPwdBtn">
                        <i class="bi bi-clipboard me-1"></i>Sao chép
                    </button>
                </div>
                <div class="alert alert-danger small mb-0">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>
                    <strong>Lưu ý bảo mật:</strong> Mật khẩu tạm chỉ hiển thị <strong>MỘT LẦN DUY NHẤT</strong>. Khi đóng hộp thoại hoặc tải lại trang sẽ không thể xem lại; mọi thiết bị của khách đã bị đăng xuất và khách bắt buộc phải đổi mật khẩu ngay sau khi đăng nhập.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Đã gửi cho khách &amp; Đóng</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        var modalEl = document.getElementById('temporaryPasswordModal');
        if (!modalEl || typeof bootstrap === 'undefined') return;

        var modal = new bootstrap.Modal(modalEl);
        var nameEl = document.getElementById('tempPwdCustomerName');
        var phoneEl = document.getElementById('tempPwdCustomerPhone');
        var valueEl = document.getElementById('tempPwdValue');
        var copyBtn = document.getElementById('copyTempPwdBtn');
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        modalEl.addEventListener('hidden.bs.modal', function () {
            if (valueEl) valueEl.textContent = '--------';
            if (nameEl) nameEl.textContent = '-';
            if (phoneEl) phoneEl.textContent = '-';
            if (copyBtn) copyBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Sao chép';
        });

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var pwd = valueEl ? valueEl.textContent.trim() : '';
                if (!pwd || pwd === '--------') return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(pwd).then(function () {
                        copyBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Đã sao chép';
                    });
                }
            });
        }

        document.querySelectorAll('.js-issue-temp-password').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                var url = btn.getAttribute('data-url');
                var customerId = btn.getAttribute('data-customer-id');
                var customerName = btn.getAttribute('data-customer-name') || '';
                var customerPhone = btn.getAttribute('data-customer-phone') || '';

                var ok = window.confirm(
                    'Cấp mật khẩu tạm mới cho "' + customerName + '" (' + customerPhone + ')?\n' +
                    'Toàn bộ thiết bị đang đăng nhập của khách sẽ bị đăng xuất và khách buộc phải đổi mật khẩu sau khi đăng nhập.'
                );
                if (!ok) return;

                btn.disabled = true;
                try {
                    var res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    var data = await res.json();
                    if (!res.ok || !data.temporary_password) {
                        window.alert(data.message || 'Không thể cấp mật khẩu tạm lúc này.');
                        return;
                    }

                    if (nameEl) nameEl.textContent = data.customer_name || customerName;
                    if (phoneEl) phoneEl.textContent = data.customer_phone || customerPhone;
                    if (valueEl) valueEl.textContent = data.temporary_password;

                    var badge = document.querySelector('[data-must-change-badge="' + customerId + '"]');
                    if (badge) badge.classList.remove('d-none');

                    modal.show();
                } catch (err) {
                    window.alert('Lỗi kết nối máy chủ khi cấp mật khẩu tạm.');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    })();
</script>
@endsection
