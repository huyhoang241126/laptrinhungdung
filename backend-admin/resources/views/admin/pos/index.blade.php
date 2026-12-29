@extends('admin.layouts.app')

@section('title', 'Bán tại quầy (POS)')

@section('styles')
<style>
    .pos-product-card {
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
        border: 1px solid var(--coffee-border);
        border-radius: 14px;
        background-color: var(--coffee-card);
        overflow: hidden;
    }
    .pos-product-card:hover:not(.pos-out-of-stock) {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(44, 30, 22, 0.1);
        border-color: var(--coffee-accent);
    }
    .pos-out-of-stock {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .pos-product-thumb {
        width: 100%;
        height: 120px;
        object-fit: cover;
        background-color: #f4efea;
    }
    .pos-product-placeholder {
        width: 100%;
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(111, 78, 55, 0.08);
        color: var(--coffee-primary);
        font-size: 2rem;
    }
    .pos-cart-panel {
        position: sticky;
        top: 76px;
    }
    .pos-option-tile {
        border: 1px solid var(--coffee-border);
        border-radius: 10px;
        padding: 0.5rem 0.75rem;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .pos-option-tile.selected {
        border-color: var(--coffee-primary);
        background-color: rgba(200, 125, 85, 0.15);
    }
    .pos-cat-btn.active {
        background-color: var(--coffee-primary);
        color: #fff;
        border-color: var(--coffee-primary);
    }
</style>
@endsection

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">
            <i class="bi bi-shop me-2 text-warning"></i>Bán tại quầy (POS)
        </h1>
        <p class="text-muted small mb-0">
            Tạo đơn trực tiếp tại quầy (Tại bàn / Mang đi), hỗ trợ tùy chọn món, khách thành viên, Tiền mặt hoặc VietQR, in Bill 80mm &amp; Tem ly 50x30mm.
        </p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" id="posQuizBtn" class="btn btn-sm btn-coffee rounded-pill px-3 fw-semibold">
            <i class="bi bi-magic me-1"></i>Tư vấn chọn món (Quiz)
        </button>
        <a href="{{ route('public.menu') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-journal-text me-1"></i>Menu tại quầy
        </a>
        <a href="{{ route('admin.barista.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-fire me-1 text-warning"></i>Màn hình Pha chế
        </a>
    </div>
</div>

<div id="posToast" class="alert d-none py-2 px-3 shadow-sm mb-3" role="alert"></div>

<div class="row g-3">
    <!-- Cột trái: Danh mục, Tìm kiếm & Thực đơn -->
    <div class="col-12 col-lg-7 col-xl-8">
        <div class="card mb-3">
            <div class="card-body py-2">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-12 col-md-7">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                id="posSearchInput"
                                class="form-control"
                                aria-label="Tìm nhanh tên món"
                                placeholder="Tìm nhanh tên món (VD: Cà phê sữa đá, Trà đào)..."
                            >
                            <button type="button" id="posClearSearchBtn" class="btn btn-outline-secondary d-none" aria-label="Xóa từ khóa tìm kiếm">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 col-md-5 text-md-end small text-muted">
                        Hiển thị <strong id="posProductCount">{{ count($catalogProducts) }}</strong> món trong thực đơn
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1" id="posCategoryBar">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill pos-cat-btn active" data-cat-id="">
                        Tất cả
                    </button>
                    @foreach($categories as $cat)
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill pos-cat-btn" data-cat-id="{{ $cat->id }}">
                            {{ $cat->name }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="row g-3" id="posProductGrid"></div>
    </div>

    <!-- Cột phải: Giỏ hàng & Thanh toán -->
    <div class="col-12 col-lg-5 col-xl-4">
        <div class="card pos-cart-panel">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bag-check me-2"></i>Đơn hàng tại quầy</span>
                <button type="button" id="posClearCartBtn" class="btn btn-sm btn-outline-danger py-0 px-2 d-none">
                    Xóa giỏ
                </button>
            </div>
            <div class="card-body">
                <!-- 1. Hình thức phục vụ -->
                <fieldset class="mb-3 border-0 p-0">
                    <legend class="form-label small fw-bold mb-1 float-none w-auto px-0" style="font-size: 0.875rem;">Hình thức phục vụ</legend>
                    <div class="btn-group w-100 mb-2" role="group">
                        <input type="radio" class="btn-check" name="posOrderType" id="posTypeDineIn" value="dine_in" checked>
                        <label class="btn btn-outline-dark btn-sm fw-semibold" for="posTypeDineIn">
                            <i class="bi bi-cup-hot me-1"></i>Tại bàn
                        </label>
                        <input type="radio" class="btn-check" name="posOrderType" id="posTypeTakeaway" value="takeaway">
                        <label class="btn btn-outline-dark btn-sm fw-semibold" for="posTypeTakeaway">
                            <i class="bi bi-bag me-1"></i>Mang đi
                        </label>
                    </div>
                    <div id="posTableSelectWrap">
                        <select id="posTableSelect" class="form-select form-select-sm" aria-label="Chọn bàn phục vụ">
                            @foreach($tables as $t)
                                <option value="{{ $t->id }}">
                                    Bàn số {{ $t->table_number }} ({{ $t->capacity }} ghế) - {{ $t->status === 'occupied' ? 'Đang có khách' : 'Trống' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>

                <!-- 2. Tìm khách hàng thành viên theo SĐT -->
                <div class="mb-3">
                    <label for="posCustomerQuery" class="form-label small fw-bold mb-1">Khách hàng thành viên (Tùy chọn)</label>
                    <div id="posSelectedCustomerBox" class="d-none border rounded-3 p-2 bg-body-tertiary mb-1">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-bold small" id="posCustomerName">--</div>
                                <div class="text-muted" style="font-size: 0.78rem;" id="posCustomerMeta">--</div>
                            </div>
                            <button type="button" id="posRemoveCustomerBtn" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                Khách lẻ
                            </button>
                        </div>
                    </div>
                    <div id="posCustomerSearchWrap" class="position-relative">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input
                                type="text"
                                id="posCustomerQuery"
                                class="form-control"
                                placeholder="Nhập SĐT khách hàng để tích điểm..."
                                autocomplete="off"
                            >
                        </div>
                        <div
                            id="posCustomerResults"
                            class="list-group position-absolute start-0 end-0 mt-1 shadow d-none"
                            style="z-index: 1050; max-height: 210px; overflow-y: auto;"
                        ></div>
                    </div>
                </div>

                <!-- 3. Danh sách món trong giỏ -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-bold">Món đã chọn</span>
                        <span class="badge bg-secondary rounded-pill" id="posCartCountBadge">0 món</span>
                    </div>
                    <div id="posCartItems" class="border rounded-3 p-2" style="max-height: 250px; overflow-y: auto;">
                        <div class="text-center text-muted small py-3">Chưa có món nào trong đơn.</div>
                    </div>
                </div>

                <!-- 4. Tổng tiền & Thanh toán -->
                <div class="border-top pt-2 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Tạm tính (Server chốt giá):</span>
                        <span class="fs-5 fw-bold text-danger" id="posCartTotal">0 đ</span>
                    </div>

                    <fieldset class="border-0 p-0 m-0">
                        <legend class="form-label small fw-bold mb-1 float-none w-auto px-0" style="font-size: 0.875rem;">Phương thức thanh toán</legend>
                        <div class="btn-group w-100 mb-2" role="group">
                            <input type="radio" class="btn-check" name="posPaymentMethod" id="posPayCash" value="cash" checked>
                            <label class="btn btn-outline-success btn-sm fw-semibold" for="posPayCash">
                                <i class="bi bi-cash-coin me-1"></i>Tiền mặt
                            </label>
                            <input type="radio" class="btn-check" name="posPaymentMethod" id="posPayVietqr" value="vietqr">
                            <label class="btn btn-outline-primary btn-sm fw-semibold" for="posPayVietqr">
                                <i class="bi bi-qr-code me-1"></i>VietQR
                            </label>
                        </div>
                    </fieldset>

                    <div id="posCashBox" class="border rounded-3 p-2 bg-body-tertiary">
                        <label for="posAmountReceived" class="form-label small fw-semibold mb-1">Tiền khách đưa (VND)</label>
                        <input
                            type="number"
                            id="posAmountReceived"
                            class="form-control form-control-sm fw-bold mb-2"
                            min="0"
                            step="1000"
                            value="0"
                        >
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 pos-cash-quick" data-mode="exact">Vừa đủ</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 pos-cash-quick" data-amount="50000">50k</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 pos-cash-quick" data-amount="100000">100k</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 pos-cash-quick" data-amount="200000">200k</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 pos-cash-quick" data-amount="500000">500k</button>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted">Tiền thối trả khách:</span>
                            <strong id="posCashChange" class="text-success">0 đ</strong>
                        </div>
                    </div>

                    <div id="posVietqrHint" class="d-none border rounded-3 p-2 bg-body-tertiary small text-muted">
                        <i class="bi bi-info-circle me-1 text-primary"></i>
                        Đơn VietQR sẽ hiển thị mã QR thanh toán và đồng bộ ngay sang cột <strong>Chờ thu tiền</strong> trên màn hình Pha chế.
                    </div>
                </div>

                <button type="button" id="posSubmitBtn" class="btn btn-coffee w-100 py-2 fw-bold" disabled>
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="posSubmitSpinner" role="status" aria-hidden="true"></span>
                    <i class="bi bi-check2-circle me-1"></i>Tạo đơn &amp; Thanh toán
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal chọn tùy chọn & ghi chú món -->
<div class="modal fade" id="posProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="posModalTitle">Tên món</h5>
                    <div class="small text-muted" id="posModalBasePrice">0 đ</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3 d-none" id="posModalDescription"></p>
                <div id="posModalError" class="alert alert-danger py-2 px-3 small d-none"></div>
                <div id="posModalGroups"></div>
                <div class="mt-3">
                    <label for="posModalNote" class="form-label small fw-bold">Ghi chú cho Barista</label>
                    <input type="text" id="posModalNote" class="form-control form-control-sm" maxlength="255" placeholder="VD: Ít ngọt, khuấy đều...">
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                    <label for="posModalQty" class="small fw-bold mb-0">Số lượng:</label>
                    <div class="input-group input-group-sm" style="width: 120px;">
                        <button type="button" class="btn btn-outline-secondary" id="posModalQtyMinus" aria-label="Giảm số lượng">-</button>
                        <input type="text" class="form-control text-center fw-bold" id="posModalQty" aria-label="Số lượng" value="1" readonly>
                        <button type="button" class="btn btn-outline-secondary" id="posModalQtyPlus" aria-label="Tăng số lượng">+</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-coffee fw-bold" id="posModalAddBtn">
                    Thêm vào đơn - <span id="posModalTotal">0 đ</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal kết quả đơn hàng + VietQR + In ấn -->
<div class="modal fade" id="posResultModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="posResultTitle">Kết quả đơn hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded-3 p-3 bg-body-tertiary mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Số thứ tự / Mã đơn:</span>
                        <strong id="posResCode">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Phục vụ:</span>
                        <strong id="posResLocation">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Khách hàng:</span>
                        <strong id="posResCustomer">--</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Thành tiền:</span>
                        <strong class="text-danger fs-5" id="posResTotal">0 đ</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1 d-none" id="posResChangeRow">
                        <span class="text-muted">Tiền thối trả khách:</span>
                        <strong class="text-success" id="posResChange">0 đ</strong>
                    </div>
                    <div class="d-flex justify-content-between d-none" id="posResPointsRow">
                        <span class="text-muted">Điểm tích lũy cộng thêm:</span>
                        <strong class="text-primary" id="posResPoints">+0 điểm</strong>
                    </div>
                </div>

                <div id="posResQrBox" class="d-none text-center border rounded-3 p-3 mb-3">
                    <div class="small fw-bold text-primary mb-2">Khách quét mã VietQR để thanh toán</div>
                    <img id="posResQrImg" alt="VietQR" class="img-fluid rounded border mb-2 d-none" style="max-height: 240px;">
                    <div class="small text-muted" id="posResQrInfo">--</div>
                    <button type="button" id="posResConfirmQrBtn" class="btn btn-success w-100 fw-bold mt-3">
                        <i class="bi bi-check2-circle me-1"></i>Xác nhận đã nhận tiền VietQR
                    </button>
                </div>

                <div class="d-flex gap-2">
                    <a id="posResPrintBillBtn" href="#" target="_blank" class="btn btn-outline-dark flex-grow-1 fw-semibold">
                        <i class="bi bi-printer me-1"></i>In Bill 80mm
                    </a>
                    <a id="posResPrintLabelsBtn" href="#" target="_blank" class="btn btn-outline-primary flex-grow-1 fw-semibold">
                        <i class="bi bi-tag me-1"></i>In Tem 50x30mm
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-coffee w-100 fw-bold" id="posResNewOrderBtn" data-bs-dismiss="modal">
                    <i class="bi bi-plus-circle me-1"></i>Tạo đơn mới
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/drink-quiz.js') }}?v={{ filemtime(public_path('js/drink-quiz.js')) }}"></script>
<script>
(function () {
    const products = @json($catalogProducts);
    const searchCustomerUrl = @json(route('admin.pos.customers.search'));
    const storeOrderUrl = @json(route('admin.pos.orders.store'));
    const storageBaseUrl = @json(asset('storage'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let selectedCategoryId = '';
    let searchKeyword = '';
    let cart = [];
    let selectedCustomer = null;
    let activeProduct = null;
    let activeGroupSelections = {};
    let activeQty = 1;
    let isSubmitting = false;
    let clientRequestId = generateRequestId();
    let lastCreatedOrder = null;
    let cashManuallyEdited = false;

    function generateRequestId() {
        if (window.crypto?.randomUUID) {
            return window.crypto.randomUUID();
        }
        return 'pos_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
    }

    function formatVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + ' đ';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function showToast(msg, isError = false) {
        const el = document.getElementById('posToast');
        if (!el) return;
        el.className = `alert ${isError ? 'alert-danger' : 'alert-success'} py-2 px-3 shadow-sm mb-3`;
        el.textContent = msg;
        el.classList.remove('d-none');
        setTimeout(() => el.classList.add('d-none'), 4500);
    }

    function renderProducts() {
        const grid = document.getElementById('posProductGrid');
        const kw = searchKeyword.trim().toLowerCase();
        const filtered = products.filter(p => {
            const matchCat = !selectedCategoryId || String(p.category_id) === String(selectedCategoryId);
            const matchKw = !kw || String(p.name || '').toLowerCase().includes(kw);
            return matchCat && matchKw;
        });

        document.getElementById('posProductCount').textContent = filtered.length;

        if (filtered.length === 0) {
            grid.innerHTML = '<div class="col-12"><div class="card p-4 text-center text-muted">Không tìm thấy món phù hợp.</div></div>';
            return;
        }

        grid.innerHTML = filtered.map(p => {
            const isOut = p.status === 'out_of_stock';
            const imgHtml = p.has_image && p.image_path
                ? `<img src="${escapeHtml(storageBaseUrl + '/' + p.image_path.replace(/^\/+/, ''))}" alt="${escapeHtml(p.name)}" class="pos-product-thumb">`
                : `<div class="pos-product-placeholder"><i class="bi bi-cup-hot"></i></div>`;

            return `
                <div class="col-6 col-md-4 col-xl-3">
                    <div class="pos-product-card h-100 d-flex flex-column ${isOut ? 'pos-out-of-stock' : ''}" data-product-id="${p.id}">
                        ${imgHtml}
                        <div class="p-2 d-flex flex-column flex-grow-1 justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-1">
                                    <div class="fw-bold small">${escapeHtml(p.name)}</div>
                                    ${isOut ? '<span class="badge bg-danger flex-shrink-0">Hết</span>' : ''}
                                </div>
                                ${p.description ? `<div class="text-muted mt-1" style="font-size: 0.75rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">${escapeHtml(p.description)}</div>` : ''}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                                <span class="fw-bold text-primary small">${formatVnd(p.price)}</span>
                                <span class="badge bg-light text-dark border">${p.has_options ? 'Tùy chọn' : 'Thêm'}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        grid.querySelectorAll('.pos-product-card').forEach(card => {
            card.addEventListener('click', () => {
                const pid = Number(card.getAttribute('data-product-id'));
                const prod = products.find(x => Number(x.id) === pid);
                if (!prod || prod.status === 'out_of_stock') return;
                openProductModal(prod);
            });
        });
    }

    function openProductModal(product) {
        activeProduct = product;
        activeQty = 1;
        activeGroupSelections = {};
        document.getElementById('posModalQty').value = '1';
        document.getElementById('posModalNote').value = '';
        document.getElementById('posModalError').classList.add('d-none');
        document.getElementById('posModalTitle').textContent = product.name;
        document.getElementById('posModalBasePrice').textContent = `Giá gốc: ${formatVnd(product.price)}`;

        const descEl = document.getElementById('posModalDescription');
        if (product.description) {
            descEl.textContent = product.description;
            descEl.classList.remove('d-none');
        } else {
            descEl.classList.add('d-none');
        }

        const groups = Array.isArray(product.option_groups) ? product.option_groups.filter(g => g && g.is_active !== false) : [];
        groups.forEach(group => {
            const opts = (group.options || []).filter(o => o && o.is_active !== false);
            const defaults = opts.filter(o => Boolean(o.is_default)).map(o => Number(o.id));
            if (group.type === 'single') {
                activeGroupSelections[group.id] = defaults.length > 0 ? [defaults[0]] : (group.is_required && opts.length > 0 ? [Number(opts[0].id)] : []);
            } else {
                const max = Number(group.max_select || 0) > 0 ? Number(group.max_select) : opts.length;
                activeGroupSelections[group.id] = defaults.slice(0, max);
            }
        });

        renderModalOptionGroups(groups);
        updateModalPrice();

        const modalEl = document.getElementById('posProductModal');
        if (modalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function renderModalOptionGroups(groups) {
        const container = document.getElementById('posModalGroups');
        if (!groups.length) {
            container.innerHTML = '<div class="text-muted small">Món này không có tùy chọn thêm.</div>';
            return;
        }

        container.innerHTML = groups.map(group => {
            const selectedIds = activeGroupSelections[group.id] || [];
            const isSingle = group.type === 'single';
            const ruleLabel = isSingle
                ? (group.is_required ? 'Bắt buộc chọn 1' : 'Chọn tối đa 1')
                : `Chọn tối đa ${group.max_select || 99}`;

            const optsHtml = (group.options || [])
                .filter(o => o && o.is_active !== false)
                .map(opt => {
                    const checked = selectedIds.includes(Number(opt.id));
                    const extra = Number(opt.extra_price || 0);
                    return `
                        <div class="col-6">
                            <div class="pos-option-tile d-flex justify-content-between align-items-center ${checked ? 'selected' : ''}" data-group-id="${group.id}" data-option-id="${opt.id}">
                                <span class="small ${checked ? 'fw-bold' : ''}">${escapeHtml(opt.name)}</span>
                                <span class="small ${extra > 0 ? 'text-danger fw-semibold' : 'text-muted'}">${extra > 0 ? '+' + formatVnd(extra) : '+0 đ'}</span>
                            </div>
                        </div>
                    `;
                }).join('');

            return `
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold">${escapeHtml(group.name)}</span>
                        <span class="badge ${group.is_required ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary'}">${ruleLabel}</span>
                    </div>
                    <div class="row g-2">${optsHtml}</div>
                </div>
            `;
        }).join('');

        container.querySelectorAll('.pos-option-tile').forEach(tile => {
            tile.addEventListener('click', () => {
                const gid = Number(tile.getAttribute('data-group-id'));
                const oid = Number(tile.getAttribute('data-option-id'));
                const group = groups.find(g => Number(g.id) === gid);
                if (!group) return;

                const current = activeGroupSelections[gid] || [];
                const errEl = document.getElementById('posModalError');
                errEl.classList.add('d-none');

                if (group.type === 'single') {
                    if (current.includes(oid)) {
                        if (!group.is_required && Number(group.min_select || 0) === 0) {
                            activeGroupSelections[gid] = [];
                        }
                    } else {
                        activeGroupSelections[gid] = [oid];
                    }
                } else {
                    if (current.includes(oid)) {
                        activeGroupSelections[gid] = current.filter(id => id !== oid);
                    } else {
                        const max = Number(group.max_select || 0) > 0 ? Number(group.max_select) : 99;
                        if (current.length >= max) {
                            errEl.textContent = `Nhóm "${group.name}" chỉ cho phép chọn tối đa ${max} lựa chọn.`;
                            errEl.classList.remove('d-none');
                            return;
                        }
                        activeGroupSelections[gid] = [...current, oid];
                    }
                }

                renderModalOptionGroups(groups);
                updateModalPrice();
            });
        });
    }

    function getSelectedModalOptions() {
        if (!activeProduct) return [];
        const groups = Array.isArray(activeProduct.option_groups) ? activeProduct.option_groups.filter(g => g && g.is_active !== false) : [];
        const chosen = [];
        groups.forEach(group => {
            const ids = activeGroupSelections[group.id] || [];
            (group.options || []).forEach(opt => {
                if (opt && opt.is_active !== false && ids.includes(Number(opt.id))) {
                    chosen.push({
                        id: Number(opt.id),
                        name: String(opt.name),
                        extra_price: Number(opt.extra_price || 0),
                    });
                }
            });
        });
        return chosen;
    }

    function updateModalPrice() {
        if (!activeProduct) return;
        const extra = getSelectedModalOptions().reduce((sum, o) => sum + o.extra_price, 0);
        const unit = Number(activeProduct.price || 0) + extra;
        document.getElementById('posModalTotal').textContent = formatVnd(unit * activeQty);
    }

    function addActiveProductToCart() {
        if (!activeProduct) return;
        const groups = Array.isArray(activeProduct.option_groups) ? activeProduct.option_groups.filter(g => g && g.is_active !== false) : [];
        const errEl = document.getElementById('posModalError');
        errEl.classList.add('d-none');

        for (const group of groups) {
            const chosenCount = (activeGroupSelections[group.id] || []).length;
            const minRequired = group.is_required ? Math.max(1, Number(group.min_select || 1)) : Math.max(0, Number(group.min_select || 0));
            const maxAllowed = group.type === 'single' ? 1 : (Number(group.max_select || 0) > 0 ? Number(group.max_select) : 99);
            if (chosenCount < minRequired) {
                errEl.textContent = `Vui lòng chọn tối thiểu ${minRequired} lựa chọn cho nhóm "${group.name}".`;
                errEl.classList.remove('d-none');
                return;
            }
            if (chosenCount > maxAllowed) {
                errEl.textContent = `Nhóm "${group.name}" chỉ cho phép chọn tối đa ${maxAllowed} lựa chọn.`;
                errEl.classList.remove('d-none');
                return;
            }
        }

        const note = String(document.getElementById('posModalNote').value || '').trim();
        const chosenOptions = getSelectedModalOptions();
        const optionIds = chosenOptions.map(o => o.id).sort((a, b) => a - b);
        const unitPrice = Number(activeProduct.price || 0) + chosenOptions.reduce((sum, o) => sum + o.extra_price, 0);
        const lineKey = `${activeProduct.id}|${optionIds.join(',')}|${note}`;

        const existing = cart.find(item => item.key === lineKey);
        if (existing) {
            existing.quantity += activeQty;
        } else {
            cart.push({
                key: lineKey,
                product_id: Number(activeProduct.id),
                name: String(activeProduct.name),
                unit_price: unitPrice,
                quantity: activeQty,
                note,
                option_ids: optionIds,
                option_labels: chosenOptions.map(o => o.extra_price > 0 ? `${o.name} (+${formatVnd(o.extra_price)})` : o.name),
            });
        }

        clientRequestId = generateRequestId();
        renderCart();

        const modalEl = document.getElementById('posProductModal');
        if (modalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        }
    }

    function getCartSubtotal() {
        return cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    }

    function updateCashChangeDisplay() {
        const subtotal = getCartSubtotal();
        const inputEl = document.getElementById('posAmountReceived');
        const received = Number(inputEl?.value || 0);
        const diff = received - subtotal;
        const changeEl = document.getElementById('posCashChange');
        if (!changeEl) return;

        if (subtotal === 0) {
            changeEl.textContent = '0 đ';
            changeEl.className = 'text-muted';
        } else if (diff >= 0) {
            changeEl.textContent = formatVnd(diff);
            changeEl.className = 'text-success fw-bold';
        } else {
            changeEl.textContent = `Thiếu ${formatVnd(Math.abs(diff))}`;
            changeEl.className = 'text-danger fw-bold';
        }
    }

    function renderCart() {
        const box = document.getElementById('posCartItems');
        const total = getCartSubtotal();
        const totalQty = cart.reduce((sum, i) => sum + i.quantity, 0);

        document.getElementById('posCartCountBadge').textContent = `${totalQty} món`;
        document.getElementById('posCartTotal').textContent = formatVnd(total);
        document.getElementById('posClearCartBtn').classList.toggle('d-none', cart.length === 0);
        document.getElementById('posSubmitBtn').disabled = cart.length === 0 || isSubmitting;

        if (!cashManuallyEdited) {
            document.getElementById('posAmountReceived').value = total;
        }
        updateCashChangeDisplay();

        if (cart.length === 0) {
            box.innerHTML = '<div class="text-center text-muted small py-3">Chưa có món nào trong đơn.</div>';
            return;
        }

        box.innerHTML = cart.map((item, idx) => `
            <div class="py-2 ${idx < cart.length - 1 ? 'border-bottom' : ''}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="flex-grow-1">
                        <div class="fw-bold small">${escapeHtml(item.name)}</div>
                        ${item.option_labels.length ? `<div class="text-muted" style="font-size: 0.75rem;">${escapeHtml(item.option_labels.join(', '))}</div>` : ''}
                        ${item.note ? `<div class="text-danger" style="font-size: 0.75rem;">Ghi chú: ${escapeHtml(item.note)}</div>` : ''}
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold small">${formatVnd(item.unit_price * item.quantity)}</div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="text-muted" style="font-size: 0.75rem;">Đơn giá: ${formatVnd(item.unit_price)}</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pos-cart-dec" data-idx="${idx}">-</button>
                        <span class="btn btn-outline-secondary py-0 px-2 disabled text-body fw-bold">${item.quantity}</span>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 pos-cart-inc" data-idx="${idx}">+</button>
                        <button type="button" class="btn btn-outline-danger py-0 px-2 pos-cart-del" data-idx="${idx}"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>
        `).join('');

        box.querySelectorAll('.pos-cart-dec').forEach(btn => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.getAttribute('data-idx'));
                if (cart[idx].quantity > 1) {
                    cart[idx].quantity -= 1;
                } else {
                    cart.splice(idx, 1);
                }
                clientRequestId = generateRequestId();
                renderCart();
            });
        });
        box.querySelectorAll('.pos-cart-inc').forEach(btn => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.getAttribute('data-idx'));
                cart[idx].quantity = Math.min(50, cart[idx].quantity + 1);
                clientRequestId = generateRequestId();
                renderCart();
            });
        });
        box.querySelectorAll('.pos-cart-del').forEach(btn => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.getAttribute('data-idx'));
                cart.splice(idx, 1);
                clientRequestId = generateRequestId();
                renderCart();
            });
        });
    }

    let customerSearchTimer = null;
    async function searchCustomers(query) {
        const resBox = document.getElementById('posCustomerResults');
        const cleaned = query.trim();
        if (cleaned.length < 3) {
            resBox.classList.add('d-none');
            return;
        }
        try {
            const res = await fetch(`${searchCustomerUrl}?q=${encodeURIComponent(cleaned)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            const list = data.customers || [];
            if (list.length === 0) {
                resBox.innerHTML = '<div class="list-group-item small text-muted">Không tìm thấy khách hàng phù hợp.</div>';
            } else {
                resBox.innerHTML = list.map(c => `
                    <button type="button" class="list-group-item list-group-item-action py-2 pos-pick-cust" data-id="${c.id}">
                        <div class="d-flex justify-content-between">
                            <strong class="small">${escapeHtml(c.name)}</strong>
                            <span class="badge bg-warning-subtle text-warning-emphasis">${escapeHtml(c.tier_name)}</span>
                        </div>
                        <div class="small text-muted">${escapeHtml(c.phone)} &bull; ${Number(c.points || 0)} điểm</div>
                    </button>
                `).join('');
                resBox.querySelectorAll('.pos-pick-cust').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const cid = Number(btn.getAttribute('data-id'));
                        const picked = list.find(x => Number(x.id) === cid);
                        if (!picked) return;
                        selectedCustomer = picked;
                        document.getElementById('posCustomerName').textContent = `${picked.name} (${picked.phone})`;
                        document.getElementById('posCustomerMeta').textContent = `Hạng ${picked.tier_name} (x${picked.tier_multiplier}) • ${picked.points} điểm`;
                        document.getElementById('posSelectedCustomerBox').classList.remove('d-none');
                        document.getElementById('posCustomerSearchWrap').classList.add('d-none');
                        resBox.classList.add('d-none');
                        clientRequestId = generateRequestId();
                    });
                });
            }
            resBox.classList.remove('d-none');
        } catch (_) {}
    }

    async function submitPosOrder() {
        if (isSubmitting || cart.length === 0) return;

        const orderType = document.querySelector('input[name="posOrderType"]:checked')?.value || 'dine_in';
        const paymentMethod = document.querySelector('input[name="posPaymentMethod"]:checked')?.value || 'cash';
        const tableId = orderType === 'dine_in' ? Number(document.getElementById('posTableSelect').value) : null;
        const amountReceived = paymentMethod === 'cash' ? Math.round(Number(document.getElementById('posAmountReceived').value || 0)) : null;

        if (paymentMethod === 'cash' && amountReceived < getCartSubtotal()) {
            showToast('Số tiền khách đưa chưa đủ để thanh toán đơn hàng.', true);
            return;
        }

        isSubmitting = true;
        const submitBtn = document.getElementById('posSubmitBtn');
        const spinner = document.getElementById('posSubmitSpinner');
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');

        try {
            const res = await fetch(storeOrderUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    order_type: orderType,
                    table_id: tableId,
                    customer_id: selectedCustomer ? selectedCustomer.id : null,
                    payment_method: paymentMethod,
                    amount_received: amountReceived,
                    client_request_id: clientRequestId,
                    items: cart.map(item => ({
                        product_id: item.product_id,
                        quantity: item.quantity,
                        note: item.note || null,
                        option_ids: item.option_ids
                    }))
                })
            });

            const payload = await res.json();
            if (!res.ok) {
                const firstErr = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                showToast(firstErr || payload.message || 'Không thể tạo đơn hàng.', true);
                return;
            }

            lastCreatedOrder = payload.order;
            showResultModal(payload.order, payload.vietqr);
            showToast(payload.message || 'Tạo đơn thành công.');

            // Reset giỏ & clientRequestId sau khi tạo xong đơn
            cart = [];
            selectedCustomer = null;
            cashManuallyEdited = false;
            document.getElementById('posSelectedCustomerBox').classList.add('d-none');
            document.getElementById('posCustomerSearchWrap').classList.remove('d-none');
            document.getElementById('posCustomerQuery').value = '';
            clientRequestId = generateRequestId();
            renderCart();
        } catch (_) {
            showToast('Mất kết nối tới máy chủ.', true);
        } finally {
            isSubmitting = false;
            spinner.classList.add('d-none');
            submitBtn.disabled = cart.length === 0;
        }
    }

    function resetResultQrImg() {
        const qrImg = document.getElementById('posResQrImg');
        if (!qrImg) return;
        qrImg.removeAttribute('src');
        qrImg.classList.add('d-none');
    }

    function showResultModal(order, vietqr) {
        const stt = `#${String(order.queue_number || order.id).padStart(2, '0')}`;
        document.getElementById('posResultTitle').textContent = order.payment_status === 'paid'
            ? 'Đã thu tiền & Chuyển pha chế'
            : 'Đã tạo đơn VietQR (Chờ thu tiền)';
        document.getElementById('posResCode').textContent = `${stt} - ${order.order_code}`;
        document.getElementById('posResLocation').textContent = order.order_type === 'takeaway'
            ? 'Mang đi'
            : `Bàn số ${order.table_number || '-'}`;
        document.getElementById('posResCustomer').textContent = order.customer_phone
            ? `${order.customer_name} (${order.customer_phone})`
            : 'Khách lẻ';
        document.getElementById('posResTotal').textContent = formatVnd(order.final_amount);

        const changeRow = document.getElementById('posResChangeRow');
        if (order.payment_status === 'paid' && order.payment_method === 'cash') {
            document.getElementById('posResChange').textContent = formatVnd(order.change_amount);
            changeRow.classList.remove('d-none');
        } else {
            changeRow.classList.add('d-none');
        }

        const pointsRow = document.getElementById('posResPointsRow');
        if (Number(order.points_earned || 0) > 0) {
            document.getElementById('posResPoints').textContent = `+${order.points_earned} điểm`;
            pointsRow.classList.remove('d-none');
        } else {
            pointsRow.classList.add('d-none');
        }

        const qrBox = document.getElementById('posResQrBox');
        const qrImg = document.getElementById('posResQrImg');
        if (order.payment_status !== 'paid' && vietqr?.qr_url) {
            if (qrImg) {
                qrImg.setAttribute('src', vietqr.qr_url);
                qrImg.classList.remove('d-none');
            }
            document.getElementById('posResQrInfo').textContent = `${vietqr.bank_name || vietqr.bank_id} • STK: ${vietqr.account_no} • ND: ${vietqr.transfer_content}`;
            qrBox.classList.remove('d-none');
        } else {
            resetResultQrImg();
            qrBox.classList.add('d-none');
        }

        document.getElementById('posResPrintBillBtn').href = `${order.print_url}?autoprint=1`;
        document.getElementById('posResPrintLabelsBtn').href = `${order.labels_url}?autoprint=1`;

        const modalEl = document.getElementById('posResultModal');
        if (modalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    document.getElementById('posResConfirmQrBtn')?.addEventListener('click', async function () {
        if (!lastCreatedOrder?.confirm_payment_url) return;
        this.disabled = true;
        try {
            const res = await fetch(lastCreatedOrder.confirm_payment_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({})
            });
            const payload = await res.json();
            if (!res.ok) {
                showToast(payload.message || 'Không thể xác nhận thanh toán.', true);
                return;
            }
            resetResultQrImg();
            document.getElementById('posResQrBox').classList.add('d-none');
            document.getElementById('posResultTitle').textContent = 'Đã xác nhận VietQR & Chuyển pha chế';
            if (Number(payload.order?.points_earned || 0) > 0) {
                document.getElementById('posResPoints').textContent = `+${payload.order.points_earned} điểm`;
                document.getElementById('posResPointsRow').classList.remove('d-none');
            }
            showToast(payload.message || 'Đã xác nhận thu tiền VietQR.');
        } finally {
            this.disabled = false;
        }
    });

    document.querySelectorAll('.pos-cat-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedCategoryId = btn.getAttribute('data-cat-id') || '';
            renderProducts();
        });
    });

    document.getElementById('posSearchInput')?.addEventListener('input', function () {
        searchKeyword = this.value;
        document.getElementById('posClearSearchBtn').classList.toggle('d-none', !searchKeyword);
        renderProducts();
    });

    document.getElementById('posClearSearchBtn')?.addEventListener('click', () => {
        searchKeyword = '';
        document.getElementById('posSearchInput').value = '';
        document.getElementById('posClearSearchBtn').classList.add('d-none');
        renderProducts();
    });

    document.querySelectorAll('input[name="posOrderType"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const isDineIn = document.getElementById('posTypeDineIn').checked;
            document.getElementById('posTableSelectWrap').classList.toggle('d-none', !isDineIn);
            clientRequestId = generateRequestId();
        });
    });

    document.querySelectorAll('input[name="posPaymentMethod"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const isCash = document.getElementById('posPayCash').checked;
            document.getElementById('posCashBox').classList.toggle('d-none', !isCash);
            document.getElementById('posVietqrHint').classList.toggle('d-none', isCash);
            clientRequestId = generateRequestId();
        });
    });

    document.getElementById('posAmountReceived')?.addEventListener('input', () => {
        cashManuallyEdited = true;
        updateCashChangeDisplay();
    });

    document.querySelectorAll('.pos-cash-quick').forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-mode');
            const amount = mode === 'exact' ? getCartSubtotal() : Number(btn.getAttribute('data-amount') || 0);
            document.getElementById('posAmountReceived').value = amount;
            cashManuallyEdited = mode !== 'exact';
            updateCashChangeDisplay();
        });
    });

    document.getElementById('posCustomerQuery')?.addEventListener('input', function () {
        clearTimeout(customerSearchTimer);
        const q = this.value;
        customerSearchTimer = setTimeout(() => searchCustomers(q), 250);
    });

    document.getElementById('posRemoveCustomerBtn')?.addEventListener('click', () => {
        selectedCustomer = null;
        document.getElementById('posSelectedCustomerBox').classList.add('d-none');
        document.getElementById('posCustomerSearchWrap').classList.remove('d-none');
        document.getElementById('posCustomerQuery').value = '';
        clientRequestId = generateRequestId();
    });

    document.getElementById('posModalQtyMinus')?.addEventListener('click', () => {
        activeQty = Math.max(1, activeQty - 1);
        document.getElementById('posModalQty').value = String(activeQty);
        updateModalPrice();
    });

    document.getElementById('posModalQtyPlus')?.addEventListener('click', () => {
        activeQty = Math.min(50, activeQty + 1);
        document.getElementById('posModalQty').value = String(activeQty);
        updateModalPrice();
    });

    document.getElementById('posModalAddBtn')?.addEventListener('click', addActiveProductToCart);

    document.getElementById('posClearCartBtn')?.addEventListener('click', () => {
        cart = [];
        cashManuallyEdited = false;
        clientRequestId = generateRequestId();
        renderCart();
    });

    document.getElementById('posSubmitBtn')?.addEventListener('click', submitPosOrder);

    // Gỡ src ảnh VietQR khi bắt đầu đơn mới hoặc đóng modal kết quả
    document.getElementById('posResNewOrderBtn')?.addEventListener('click', () => {
        resetResultQrImg();
        document.getElementById('posResQrBox')?.classList.add('d-none');
    });
    document.getElementById('posResultModal')?.addEventListener('hidden.bs.modal', () => {
        resetResultQrImg();
    });

    // Blur phần tử đang focus bên trong modal khi đóng để tránh cảnh báo aria-hidden
    document.getElementById('posProductModal')?.addEventListener('hide.bs.modal', function () {
        if (document.activeElement && this.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    });

    // Quiz tư vấn chọn món: nhân viên hỏi khách 5 câu, bấm "Thêm vào đơn" để mở ngay hộp chọn tùy chọn món.
    document.getElementById('posQuizBtn')?.addEventListener('click', () => {
        if (!window.DrinkQuiz) return;
        window.DrinkQuiz.open({
            title: 'Tư vấn chọn món cho khách',
            subtitle: 'Hỏi khách 5 câu nhanh để gợi ý món hợp khẩu vị.',
            resultSubtitle: 'Bấm "Thêm vào đơn" để chọn size / topping rồi thêm vào giỏ.',
            pickLabel: '+ Thêm vào đơn',
            products: () => products.map(p => ({
                id: p.id,
                name: p.name,
                description: p.description,
                category_name: p.category_name,
                price: p.price,
                available: p.status !== 'out_of_stock',
                image_url: p.has_image && p.image_path ? storageBaseUrl + '/' + String(p.image_path).replace(/^\/+/, '') : null,
            })),
            onPick: (picked) => {
                const prod = products.find(x => Number(x.id) === Number(picked.id));
                if (prod && prod.status !== 'out_of_stock') {
                    openProductModal(prod);
                }
            },
        });
    });

    renderProducts();
    renderCart();
})();
</script>
@endsection

