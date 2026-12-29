@extends('admin.layouts.app')

@section('title', 'Cấu hình Tài khoản Ngân hàng VietQR')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Cấu hình Tài khoản Nhận tiền VietQR (Napas 247)</h1>
    <p class="text-muted small mb-0">
        Thông tin tài khoản dưới đây dùng để sinh mã VietQR tự động kèm số tiền và nội dung <code>COFFEE HD...</code> trên Mobile App Khách hàng.
    </p>
</div>

<div class="row g-4">
    <!-- Cột trái: Form Cấu hình -->
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header">Thiết lập Tài khoản Thụ hưởng & Chế độ Demo</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bank-settings.update') }}" id="bankSettingForm">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="bankIdSelect" class="form-label fw-semibold">Ngân hàng thụ hưởng (Chuẩn Napas) <span class="text-danger">*</span></label>
                        <select name="bank_id" id="bankIdSelect" class="form-select" required>
                            @foreach($banks as $code => $label)
                                <option value="{{ $code }}" data-bank-name="{{ $label }}" @selected(old('bank_id', $bankSetting->bank_id) === $code)>
                                    {{ $code }} — {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="bank_name" id="bankNameHidden" value="{{ old('bank_name', $bankSetting->bank_name) }}">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="accountNoInput" class="form-label fw-semibold">Số tài khoản ngân hàng <span class="text-danger">*</span></label>
                            <input type="text" name="account_no" id="accountNoInput" class="form-control fw-bold" value="{{ old('account_no', $bankSetting->account_no) }}" placeholder="VD: 0123456789" required>
                        </div>
                        <div class="col-md-6">
                            <label for="qrTemplateSelect" class="form-label fw-semibold">Mẫu hiển thị QR</label>
                            <select name="qr_template" id="qrTemplateSelect" class="form-select">
                                <option value="compact2" @selected(old('qr_template', $bankSetting->qr_template) === 'compact2')>compact2 (Chuẩn có Logo + Số tiền)</option>
                                <option value="compact" @selected(old('qr_template', $bankSetting->qr_template) === 'compact')>compact (Gọn nhẹ)</option>
                                <option value="qr_only" @selected(old('qr_template', $bankSetting->qr_template) === 'qr_only')>qr_only (Chỉ khung mã QR)</option>
                                <option value="print" @selected(old('qr_template', $bankSetting->qr_template) === 'print')>print (Bản in đầy đủ)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="accountNameInput" class="form-label fw-semibold">Tên chủ tài khoản (In hoa không dấu) <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" id="accountNameInput" class="form-control text-uppercase fw-semibold" value="{{ old('account_name', $bankSetting->account_name) }}" placeholder="VD: NGUYEN VAN A" required>
                    </div>

                    <div class="p-3 rounded-3 border bg-warning-subtle border-warning mb-4">
                        <div class="form-check form-switch">
                            <input type="hidden" name="auto_approve_demo" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="autoApproveSwitch" name="auto_approve_demo" value="1" @checked(old('auto_approve_demo', $bankSetting->auto_approve_demo))>
                            <label class="form-check-label fw-bold text-dark" for="autoApproveSwitch">
                                Chế độ Demo: Tự động duyệt thanh toán khi khách bấm "Tôi đã chuyển khoản"
                            </label>
                        </div>
                        <div class="small text-muted mt-1">
                            Khi bật: Khách bấm xác nhận trên App sẽ tự động chuyển đơn sang <code>paid</code>, cộng điểm Loyalty và đẩy thẳng sang cột <strong>Chờ pha chế</strong> ngay lập tức. Khi tắt: Thu ngân kiểm tra biến động số dư rồi bấm duyệt trên Màn hình Pha chế.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-coffee px-4">
                        <i class="bi bi-save me-1"></i>Lưu Cấu hình VietQR
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Cột phải: Live Preview VietQR 50.000đ -->
    <div class="col-12 col-lg-5">
        <div class="card text-center">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-eye me-1"></i>Xem trước VietQR Trực tiếp (Live Preview)</span>
                <span class="badge bg-success">50.000 đ</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Bạn có thể mở ứng dụng Ngân hàng thật trên điện thoại để quét kiểm tra ngay trước khi bấm Lưu:
                </p>
                <div class="p-3 bg-white border rounded-4 d-inline-block shadow-sm mb-3">
                    <img id="vietQrPreviewImg" src="{{ $previewQr['qr_url'] }}" alt="VietQR Live Preview" class="img-fluid" style="max-width: 270px; min-height: 240px;">
                </div>
                <div class="small text-start bg-light p-3 rounded-3 border">
                    <div>Ngân hàng: <strong id="previewBankLabel">{{ $bankSetting->bank_id }} — {{ $bankSetting->bank_name }}</strong></div>
                    <div>Số tài khoản: <strong id="previewAccountNo">{{ $bankSetting->account_no }}</strong></div>
                    <div>Chủ tài khoản: <strong id="previewAccountName">{{ $bankSetting->account_name }}</strong></div>
                    <div>Số tiền mẫu: <strong class="text-danger">50.000 VND</strong></div>
                    <div>Nội dung mẫu: <code>COFFEE DEMO 50K</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const bankSelect = document.getElementById('bankIdSelect');
        const bankNameHidden = document.getElementById('bankNameHidden');
        const accountNoInput = document.getElementById('accountNoInput');
        const accountNameInput = document.getElementById('accountNameInput');
        const templateSelect = document.getElementById('qrTemplateSelect');
        const previewImg = document.getElementById('vietQrPreviewImg');

        function stripAccentsUpper(str) {
            return String(str || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .replace(/Đ/g, 'D')
                .toUpperCase();
        }

        function updateLivePreview() {
            const bankId = (bankSelect.value || 'MB').trim();
            const selectedOpt = bankSelect.options[bankSelect.selectedIndex];
            const bankName = selectedOpt ? selectedOpt.getAttribute('data-bank-name') : bankId;
            bankNameHidden.value = bankName;

            const accNo = (accountNoInput.value || '0123456789').replace(/\s+/g, '');
            const accName = stripAccentsUpper(accountNameInput.value || 'COFFEE SHOP DEMO').trim();
            const tpl = templateSelect.value || 'compact2';

            const url = `https://img.vietqr.io/image/${encodeURIComponent(bankId)}-${encodeURIComponent(accNo)}-${encodeURIComponent(tpl)}.png?amount=50000&addInfo=${encodeURIComponent('COFFEE DEMO 50K')}&accountName=${encodeURIComponent(accName)}`;
            previewImg.src = url;

            document.getElementById('previewBankLabel').textContent = `${bankId} — ${bankName}`;
            document.getElementById('previewAccountNo').textContent = accNo;
            document.getElementById('previewAccountName').textContent = accName;
        }

        bankSelect?.addEventListener('change', updateLivePreview);
        accountNoInput?.addEventListener('input', updateLivePreview);
        accountNameInput?.addEventListener('blur', function () {
            this.value = stripAccentsUpper(this.value);
            updateLivePreview();
        });
        accountNameInput?.addEventListener('input', updateLivePreview);
        templateSelect?.addEventListener('change', updateLivePreview);
    })();
</script>
@endsection

