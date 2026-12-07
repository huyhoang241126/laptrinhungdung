@extends('admin.layouts.app')

@section('title', $voucher->exists ? 'Cập nhật Voucher' : 'Tạo Gói Voucher mới')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.vouchers.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại kho Voucher
    </a>
</div>

<div class="card" style="max-width: 820px;">
    <div class="card-header">
        {{ $voucher->exists ? 'Chỉnh sửa Voucher '.$voucher->code : 'Thiết lập Gói Voucher Đổi Thưởng mới' }}
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $voucher->exists ? route('admin.vouchers.update', $voucher->id) : route('admin.vouchers.store') }}">
            @csrf
            @if($voucher->exists)
                @method('PUT')
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Mã Voucher <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control text-uppercase fw-bold" value="{{ old('code', $voucher->code) }}" placeholder="VD: GIAM20K" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Tên chương trình ưu đãi <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $voucher->name) }}" placeholder="VD: Giảm 20.000đ cho đơn từ 50.000đ" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Mô tả chi tiết</label>
                <textarea name="description" rows="2" class="form-control">{{ old('description', $voucher->description) }}</textarea>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Loại Voucher <span class="text-danger">*</span></label>
                    <select name="type" id="voucherTypeSelect" class="form-select" required>
                        <option value="fixed" @selected(old('type', $voucher->type) === 'fixed')>Giảm tiền cố định (VND)</option>
                        <option value="percent" @selected(old('type', $voucher->type) === 'percent')>Giảm theo phần trăm (%)</option>
                        <option value="free_item" @selected(old('type', $voucher->type) === 'free_item')>Tặng món miễn phí 0đ</option>
                    </select>
                </div>

                <div class="col-md-4" id="discountValueWrap">
                    <label class="form-label fw-semibold" id="discountValueLabel">Số tiền giảm (VND)</label>
                    <input type="number" name="discount_value" class="form-control" min="0" value="{{ old('discount_value', $voucher->discount_value) }}">
                </div>

                <div class="col-md-4" id="maxDiscountWrap">
                    <label class="form-label fw-semibold">Giảm tối đa (VND)</label>
                    <input type="number" name="max_discount" class="form-control" min="0" value="{{ old('max_discount', $voucher->max_discount) }}" placeholder="VD: 30000">
                </div>

                <div class="col-md-8 d-none" id="freeProductWrap">
                    <label class="form-label fw-semibold">Chọn Món tặng miễn phí 0đ <span class="text-danger">*</span></label>
                    @if($voucher->exists && $voucher->freeProduct && $voucher->freeProduct->trashed())
                        <div class="alert alert-warning py-2 small mb-2">
                            Món tặng hiện tại (<strong>{{ $voucher->freeProduct->name }}</strong>) đang nằm trong thùng rác. Vui lòng chọn món tặng khác hoặc khôi phục món từ thùng rác.
                        </div>
                    @endif
                    <select name="free_product_id" class="form-select">
                        <option value="">-- Chọn đồ uống / bánh ngọt --</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" @selected((int) old('free_product_id', $voucher->free_product_id) === $p->id)>
                                {{ $p->name }} ({{ number_format($p->price, 0, ',', '.') }}đ) {{ $p->status === 'out_of_stock' ? '[Hết hàng]' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Điểm cần đổi <span class="text-danger">*</span></label>
                    <input type="number" name="points_required" class="form-control" min="1" value="{{ old('points_required', $voucher->points_required) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Đơn tối thiểu (VND)</label>
                    <input type="number" name="min_order_amount" class="form-control" min="0" step="1000" value="{{ old('min_order_amount', $voucher->min_order_amount ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tổng lượt tối đa</label>
                    <input type="number" name="usage_limit_total" class="form-control" min="1" value="{{ old('usage_limit_total', $voucher->usage_limit_total) }}" placeholder="Không giới hạn">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Lượt tối đa / khách</label>
                    <input type="number" name="per_customer_limit" class="form-control" min="1" value="{{ old('per_customer_limit', $voucher->per_customer_limit) }}" placeholder="Không giới hạn">
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Bắt đầu hiệu lực</label>
                    <input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', $voucher->starts_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Hết hạn cố định</label>
                    <input type="datetime-local" name="expires_at" class="form-control" value="{{ old('expires_at', $voucher->expires_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Hoặc N ngày sau khi đổi</label>
                    <input type="number" name="valid_days" class="form-control" min="1" max="3650" value="{{ old('valid_days', $voucher->valid_days) }}" placeholder="VD: 30 ngày">
                </div>
            </div>

            <div class="mb-4">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="isActiveSwitch" name="is_active" value="1" @checked(old('is_active', $voucher->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="isActiveSwitch">Kích hoạt cho phép đổi</label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-coffee px-4">Lưu gói Voucher</button>
                <a href="{{ route('admin.vouchers.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const typeSelect = document.getElementById('voucherTypeSelect');
        const discountWrap = document.getElementById('discountValueWrap');
        const discountLabel = document.getElementById('discountValueLabel');
        const maxWrap = document.getElementById('maxDiscountWrap');
        const freeWrap = document.getElementById('freeProductWrap');

        function syncTypeFields() {
            const type = typeSelect.value;
            if (type === 'fixed') {
                discountWrap.classList.remove('d-none');
                discountLabel.textContent = 'Số tiền giảm (VND)';
                maxWrap.classList.add('d-none');
                freeWrap.classList.add('d-none');
            } else if (type === 'percent') {
                discountWrap.classList.remove('d-none');
                discountLabel.textContent = 'Phần trăm giảm (1 - 100%)';
                maxWrap.classList.remove('d-none');
                freeWrap.classList.add('d-none');
            } else {
                discountWrap.classList.add('d-none');
                maxWrap.classList.add('d-none');
                freeWrap.classList.remove('d-none');
            }
        }

        typeSelect?.addEventListener('change', syncTypeFields);
        syncTypeFields();
    })();
</script>
@endsection
