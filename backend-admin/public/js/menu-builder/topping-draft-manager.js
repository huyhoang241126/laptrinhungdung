/**
 * ToppingDraftManager
 * Quản lý trạng thái nháp (draft state) cho Topping và Size ngay trong màn hình Tạo món.
 * Cho phép thêm, sửa, xóa, bật/tắt mặc định, kéo thả hoặc bấm Lên/Xuống để sắp xếp,
 * đồng thời tích hợp bảng Gợi ý topping theo món & danh mục (chọn nhiều, tìm kiếm, tạo nhanh).
 */
(function (global) {
    'use strict';

    const ns = (global.MenuBuilder = global.MenuBuilder || {});

    class ToppingDraftManager {
        constructor(options) {
            this.suggestionService = options.suggestionService;
            this.getDishContext = options.getDishContext; // () => ({ dish, category })
            this.onDirty = typeof options.onDirty === 'function' ? options.onDirty : () => {};

            this.toppings = Array.isArray(options.initialToppings) ? options.initialToppings : [];
            this.selectedSuggestionNames = new Set();
            this.suggestionItems = [];
            this.suggestionMeta = {};
            this.toppingFetchController = null;
            this.dragSourceIndex = null;

            this.cacheElements();
            this.bindEvents();
            this.syncHiddenInputs();
            this.renderToppings();
        }

        cacheElements() {
            this.hiddenToppingsInput = document.getElementById('draftToppingsInput');

            // Khu vực Topping nháp
            this.toppingsListEl = document.getElementById('draftToppingsList');
            this.toppingCountBadge = document.getElementById('draftToppingCount');
            this.toppingAlertEl = document.getElementById('draftToppingNotice');
            this.openSuggestionBtn = document.getElementById('openToppingSuggestionBtn');

            // Bảng gợi ý Topping (Panel / Drawer)
            this.suggestionPanel = document.getElementById('toppingSuggestionPanel');
            this.closeSuggestionBtn = document.getElementById('closeToppingSuggestionBtn');
            this.suggestionSearchInput = document.getElementById('toppingSuggestionSearchInput');
            this.suggestionContextText = document.getElementById('toppingSuggestionContextText');
            this.suggestionFallbackBanner = document.getElementById('toppingSuggestionFallbackBanner');
            this.suggestionListWrap = document.getElementById('toppingSuggestionListWrap');
            this.batchAddBtn = document.getElementById('batchAddToppingsBtn');
            this.batchAddCountEl = document.getElementById('batchAddToppingsCount');

            // Form tạo topping mới ngay trong danh sách gợi ý
            this.customToppingNameInput = document.getElementById('customToppingNameInput');
            this.customToppingPriceInput = document.getElementById('customToppingPriceInput');
            this.customToppingDefaultInput = document.getElementById('customToppingDefaultInput');
            this.createCustomToppingBtn = document.getElementById('createCustomToppingBtn');
            this.customToppingErrorEl = document.getElementById('customToppingError');
        }

        bindEvents() {
            // --- Topping panel open/close ---
            this.openSuggestionBtn?.addEventListener('click', () => this.toggleSuggestionPanel(true));
            this.closeSuggestionBtn?.addEventListener('click', () => this.toggleSuggestionPanel(false));

            // Tìm kiếm trong danh sách gợi ý (debounce 250ms)
            const debouncedSearch = ns.debounce(() => this.loadSuggestions(), 250);
            this.suggestionSearchInput?.addEventListener('input', debouncedSearch);

            // Esc đóng gợi ý; Enter trên ô tìm kiếm không submit form ngoài
            this.suggestionPanel?.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    this.toggleSuggestionPanel(false);
                }
            });

            // Form "Tạo topping mới" hỗ trợ Enter để thêm ngay
            this.createCustomToppingBtn?.addEventListener('click', () => this.handleCreateCustomTopping());
            [this.customToppingNameInput, this.customToppingPriceInput].forEach((el) => {
                el?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        e.stopPropagation();
                        this.handleCreateCustomTopping();
                    }
                });
            });

            // Nút thêm nhiều topping cùng lúc
            this.batchAddBtn?.addEventListener('click', () => this.handleBatchAddSelected());
        }

        /**
         * Nạp danh sách Topping khi người dùng chọn 1 gợi ý món ăn.
         */
        applySuggestedToppings(toppings = []) {
            this.toppings = (Array.isArray(toppings) ? toppings : []).map((t, idx) => ({
                id: `tp-${Date.now()}-${idx}-${Math.random().toString(36).slice(2, 6)}`,
                name: String(t.name || '').trim(),
                extra_price: Math.max(0, Number.parseInt(t.extra_price, 10) || 0),
                is_default: Boolean(t.is_default),
            })).filter((t) => t.name !== '');

            this.clearNotice(this.toppingAlertEl);
            this.syncHiddenInputs();
            this.renderToppings();

            // Nếu bảng gợi ý đang mở, tải lại ngay để ẩn các topping vừa tự động thêm
            if (this.isSuggestionPanelOpen()) {
                this.loadSuggestions();
            }
        }

        isSuggestionPanelOpen() {
            return Boolean(this.suggestionPanel && !this.suggestionPanel.classList.contains('d-none'));
        }

        toggleSuggestionPanel(forceOpen) {
            if (!this.suggestionPanel) {
                return;
            }
            const shouldOpen = typeof forceOpen === 'boolean'
                ? forceOpen
                : this.suggestionPanel.classList.contains('d-none');

            if (shouldOpen) {
                this.suggestionPanel.classList.remove('d-none');
                this.openSuggestionBtn?.setAttribute('aria-expanded', 'true');
                this.loadSuggestions();
                setTimeout(() => this.suggestionSearchInput?.focus(), 60);
            } else {
                this.suggestionPanel.classList.add('d-none');
                this.openSuggestionBtn?.setAttribute('aria-expanded', 'false');
                this.selectedSuggestionNames.clear();
                this.updateBatchAddButton();
                this.openSuggestionBtn?.focus();
            }
        }

        syncHiddenInputs() {
            const cleanToppings = this.toppings.map((item, idx) => ({
                name: item.name.trim(),
                extra_price: Math.max(0, Number.parseInt(item.extra_price, 10) || 0),
                is_default: Boolean(item.is_default),
                sort_order: idx + 1,
            }));

            if (this.hiddenToppingsInput) {
                this.hiddenToppingsInput.value = JSON.stringify(cleanToppings);
            }
        }

        getToppingsPayload() {
            return this.toppings.map((item, idx) => ({
                name: item.name.trim(),
                extra_price: Math.max(0, Number.parseInt(item.extra_price, 10) || 0),
                is_default: Boolean(item.is_default),
                sort_order: idx + 1,
            }));
        }

        /**
         * Kiểm tra nhanh dữ liệu topping draft trước khi submit.
         * @returns {string[]} danh sách thông báo lỗi
         */
        validateDraft() {
            const errors = [];
            const seenToppings = new Set();

            this.toppings.forEach((item, index) => {
                const name = String(item.name || '').trim();
                const norm = ns.normalizeText(name);
                const price = Number(item.extra_price);

                if (name === '') {
                    errors.push(`Topping thứ ${index + 1} đang để trống tên.`);
                } else if (seenToppings.has(norm)) {
                    errors.push(`Không được trùng tên topping "${name}" trong cùng một món.`);
                } else {
                    seenToppings.add(norm);
                }

                if (!Number.isFinite(price) || price < 0) {
                    errors.push(`Giá cộng thêm của topping "${name || `#${index + 1}`}" phải lớn hơn hoặc bằng 0đ.`);
                }
            });

            return errors;
        }

        // =====================================================================
        // QUẢN LÝ TOPPING DRAFT
        // =====================================================================
        addTopping(name, extraPrice = 0, isDefault = false) {
            const trimmed = String(name || '').trim();
            if (trimmed === '') {
                return { ok: false, error: 'Vui lòng nhập tên topping.' };
            }

            const parsedPrice = Number.parseInt(extraPrice, 10);
            if (Number.isNaN(parsedPrice) || parsedPrice < 0) {
                return { ok: false, error: 'Giá topping phải là số >= 0đ.' };
            }

            const norm = ns.normalizeText(trimmed);
            const duplicate = this.toppings.some((t) => ns.normalizeText(t.name) === norm);
            if (duplicate) {
                return { ok: false, error: `Topping "${trimmed}" đã tồn tại trong món này.` };
            }

            this.toppings.push({
                id: `tp-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                name: trimmed,
                extra_price: parsedPrice,
                is_default: Boolean(isDefault),
            });

            this.syncHiddenInputs();
            this.renderToppings();
            this.onDirty();

            if (this.isSuggestionPanelOpen()) {
                this.loadSuggestions();
            }

            return { ok: true };
        }

        handleCreateCustomTopping() {
            const name = this.customToppingNameInput?.value || '';
            const price = this.customToppingPriceInput?.value || '0';
            const isDefault = Boolean(this.customToppingDefaultInput?.checked);

            const res = this.addTopping(name, price, isDefault);
            if (!res.ok) {
                if (this.customToppingErrorEl) {
                    this.customToppingErrorEl.textContent = res.error;
                    this.customToppingErrorEl.classList.remove('d-none');
                }
                this.customToppingNameInput?.focus();
                return;
            }

            if (this.customToppingErrorEl) {
                this.customToppingErrorEl.classList.add('d-none');
            }
            if (this.customToppingNameInput) {
                this.customToppingNameInput.value = '';
                this.customToppingNameInput.focus();
            }
            if (this.customToppingPriceInput) {
                this.customToppingPriceInput.value = '5000';
            }
            if (this.customToppingDefaultInput) {
                this.customToppingDefaultInput.checked = false;
            }
            this.showNotice(this.toppingAlertEl, `Đã thêm topping "${name.trim()}" vào bản nháp.`, 'success');
        }

        moveTopping(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.toppings.length) {
                return;
            }
            const copy = [...this.toppings];
            const [moved] = copy.splice(index, 1);
            copy.splice(target, 0, moved);
            this.toppings = copy;
            this.syncHiddenInputs();
            this.renderToppings();
            this.onDirty();
        }

        removeTopping(index) {
            const removed = this.toppings[index];
            if (!removed) {
                return;
            }

            this.toppings.splice(index, 1);
            this.syncHiddenInputs();
            this.renderToppings();
            this.onDirty();

            if (removed.is_default) {
                this.showNotice(
                    this.toppingAlertEl,
                    `Đã xóa topping mặc định "${removed.name}". Hãy bật lại "Mặc định chọn" cho topping khác nếu món cần topping mặc định.`,
                    'warning'
                );
            }

            if (this.isSuggestionPanelOpen()) {
                this.loadSuggestions();
            }
        }

        renderToppings() {
            if (!this.toppingsListEl) {
                return;
            }
            if (this.toppingCountBadge) {
                this.toppingCountBadge.textContent = `${this.toppings.length} topping`;
            }

            if (this.toppings.length === 0) {
                this.toppingsListEl.innerHTML = `
                    <div class="text-center py-4 px-3 border rounded-3 bg-body-tertiary">
                        <i class="bi bi-cup-straw fs-3 text-muted d-block mb-2"></i>
                        <div class="fw-semibold mb-1">Chưa có topping nào cho món này</div>
                        <p class="text-muted small mb-0">
                            Bấm <strong>"+ Thêm topping"</strong> để chọn nhanh gợi ý theo món hoặc tạo topping mới (vẫn có thể lưu món ngay không cần topping).
                        </p>
                    </div>
                `;
                return;
            }

            this.toppingsListEl.innerHTML = '';
            this.toppings.forEach((item, index) => {
                const row = document.createElement('div');
                row.className = `draft-option-row border rounded-3 p-2 p-md-3 mb-2 ${item.is_default ? 'border-warning bg-warning-subtle bg-opacity-10' : 'bg-body'}`;
                row.draggable = true;
                row.dataset.index = String(index);

                row.innerHTML = `
                    <div class="d-flex flex-column flex-md-row gap-2 align-items-stretch align-items-md-center">
                        <div class="d-flex align-items-center gap-2 flex-grow-1">
                            <span class="drag-handle text-muted px-1 d-none d-md-inline-flex" title="Kéo để sắp xếp thứ tự">
                                <i class="bi bi-grip-vertical fs-5"></i>
                            </span>
                            <div class="flex-grow-1">
                                <label class="form-label small text-muted mb-1 d-md-none">Tên topping</label>
                                <input type="text"
                                       class="form-control draft-topping-name"
                                       value="${ns.escapeHtml(item.name)}"
                                       maxlength="100"
                                       placeholder="Tên topping..."
                                       style="min-height: 44px;"
                                       required>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
                            <div style="width: 128px;">
                                <label class="form-label small text-muted mb-1 d-md-none">Giá thêm (VND)</label>
                                <div class="input-group">
                                    <input type="number"
                                           class="form-control text-end fw-semibold draft-topping-price"
                                           value="${item.extra_price}"
                                           min="0"
                                           step="1000"
                                           style="min-height: 44px;">
                                    <span class="input-group-text">đ</span>
                                </div>
                            </div>
                            <div class="form-check form-switch d-flex align-items-center gap-2 mb-0 px-2 border rounded-3" style="min-height: 44px; min-width: 132px;">
                                <input class="form-check-input m-0 draft-topping-default"
                                       type="checkbox"
                                       role="switch"
                                       id="tpDef-${ns.escapeHtml(item.id)}"
                                       ${item.is_default ? 'checked' : ''}>
                                <label class="form-check-label small fw-semibold text-nowrap" for="tpDef-${ns.escapeHtml(item.id)}">
                                    Mặc định
                                </label>
                            </div>
                            <div class="btn-group" role="group" aria-label="Sắp xếp & Xóa topping">
                                <button type="button"
                                        class="btn btn-outline-secondary btn-move-up"
                                        title="Đưa lên"
                                        style="min-width: 44px; min-height: 44px;"
                                        ${index === 0 ? 'disabled' : ''}>
                                    <i class="bi bi-arrow-up"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-outline-secondary btn-move-down"
                                        title="Đưa xuống"
                                        style="min-width: 44px; min-height: 44px;"
                                        ${index === this.toppings.length - 1 ? 'disabled' : ''}>
                                    <i class="bi bi-arrow-down"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-outline-danger btn-remove-topping"
                                        title="Xóa topping"
                                        style="min-width: 44px; min-height: 44px;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;

                const nameInput = row.querySelector('.draft-topping-name');
                const priceInput = row.querySelector('.draft-topping-price');
                const defaultSwitch = row.querySelector('.draft-topping-default');

                nameInput?.addEventListener('input', (e) => {
                    const nextName = e.target.value;
                    const normNext = ns.normalizeText(nextName);
                    const hasDuplicate = normNext !== '' && this.toppings.some(
                        (other, otherIdx) => otherIdx !== index && ns.normalizeText(other.name) === normNext
                    );
                    if (hasDuplicate) {
                        e.target.classList.add('is-invalid');
                        this.showNotice(this.toppingAlertEl, `Tên topping "${nextName.trim()}" bị trùng trong cùng một món.`, 'danger');
                    } else {
                        e.target.classList.remove('is-invalid');
                        this.clearNotice(this.toppingAlertEl);
                    }
                    this.toppings[index].name = nextName;
                    this.syncHiddenInputs();
                    this.onDirty();
                });

                priceInput?.addEventListener('input', (e) => {
                    const val = Number.parseInt(e.target.value, 10);
                    if (Number.isNaN(val) || val < 0) {
                        e.target.classList.add('is-invalid');
                        this.toppings[index].extra_price = -1;
                    } else {
                        e.target.classList.remove('is-invalid');
                        this.toppings[index].extra_price = val;
                    }
                    this.syncHiddenInputs();
                    this.onDirty();
                });

                defaultSwitch?.addEventListener('change', (e) => {
                    this.toppings[index].is_default = Boolean(e.target.checked);
                    row.classList.toggle('border-warning', this.toppings[index].is_default);
                    this.syncHiddenInputs();
                    this.onDirty();
                });

                row.querySelector('.btn-move-up')?.addEventListener('click', () => this.moveTopping(index, -1));
                row.querySelector('.btn-move-down')?.addEventListener('click', () => this.moveTopping(index, 1));
                row.querySelector('.btn-remove-topping')?.addEventListener('click', () => this.removeTopping(index));

                // Hỗ trợ kéo thả sắp xếp trực quan trên Desktop
                row.addEventListener('dragstart', () => {
                    this.dragSourceIndex = index;
                    row.classList.add('opacity-50');
                });
                row.addEventListener('dragend', () => {
                    this.dragSourceIndex = null;
                    row.classList.remove('opacity-50');
                });
                row.addEventListener('dragover', (e) => {
                    e.preventDefault();
                });
                row.addEventListener('drop', (e) => {
                    e.preventDefault();
                    if (this.dragSourceIndex === null || this.dragSourceIndex === index) {
                        return;
                    }
                    const copy = [...this.toppings];
                    const [dragged] = copy.splice(this.dragSourceIndex, 1);
                    copy.splice(index, 0, dragged);
                    this.toppings = copy;
                    this.dragSourceIndex = null;
                    this.syncHiddenInputs();
                    this.renderToppings();
                    this.onDirty();
                });

                this.toppingsListEl.appendChild(row);
            });
        }

        // =====================================================================
        // BẢNG GỢI Ý TOPPING THEO MÓN & DANH MỤC
        // =====================================================================
        async loadSuggestions() {
            if (!this.suggestionListWrap) {
                return;
            }

            if (this.toppingFetchController) {
                this.toppingFetchController.abort();
            }
            this.toppingFetchController = new AbortController();

            const ctx = this.getDishContext();
            const search = String(this.suggestionSearchInput?.value || '').trim();
            const exclude = this.toppings.map((t) => t.name.trim()).filter(Boolean);

            if (this.suggestionContextText) {
                const dishText = ctx.dish ? `"${ctx.dish}"` : 'món mới';
                const catText = ctx.categoryName ? ` • Danh mục: ${ctx.categoryName}` : '';
                this.suggestionContextText.textContent = `Gợi ý theo ${dishText}${catText}`;
            }

            this.suggestionFallbackBanner?.classList.add('d-none');
            this.suggestionListWrap.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-secondary me-2" role="status"></div>
                    Đang tải gợi ý topping phù hợp...
                </div>
            `;

            try {
                const payload = await this.suggestionService.fetchToppings(
                    {
                        dish: ctx.dish || '',
                        category: ctx.category || '',
                        search,
                        exclude,
                    },
                    this.toppingFetchController.signal
                );

                this.suggestionItems = Array.isArray(payload.data) ? payload.data : [];
                this.suggestionMeta = payload.meta || {};
                this.renderSuggestions();
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                this.suggestionListWrap.innerHTML = `
                    <div class="alert alert-danger mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="bi bi-wifi-off me-1"></i>${ns.escapeHtml(err.message || 'Không thể tải danh sách gợi ý topping.')}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="retryToppingSuggestionBtn">Thử lại</button>
                    </div>
                `;
                document.getElementById('retryToppingSuggestionBtn')?.addEventListener('click', () => this.loadSuggestions());
            }
        }

        renderSuggestions() {
            if (!this.suggestionListWrap) {
                return;
            }

            if (this.suggestionMeta.fallback_used && this.suggestionFallbackBanner) {
                this.suggestionFallbackBanner.textContent = this.suggestionMeta.fallback_message
                    || 'Chưa có dữ liệu gợi ý riêng cho món này, đang hiển thị topping phổ biến theo danh mục.';
                this.suggestionFallbackBanner.classList.remove('d-none');
            } else {
                this.suggestionFallbackBanner?.classList.add('d-none');
            }

            if (this.suggestionItems.length === 0) {
                this.suggestionListWrap.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-check2-all fs-3 d-block mb-2"></i>
                        <div class="fw-semibold">Không còn topping gợi ý phù hợp để hiển thị</div>
                        <small>Bạn đã thêm hết các topping gợi ý hoặc thử từ khóa tìm kiếm khác / tạo topping mới ngay bên dưới.</small>
                    </div>
                `;
                this.selectedSuggestionNames.clear();
                this.updateBatchAddButton();
                return;
            }

            // Nhóm theo 3 tầng ưu tiên của API
            const groups = new Map();
            this.suggestionItems.forEach((item) => {
                const key = item.priority_label || 'Topping gợi ý';
                if (!groups.has(key)) {
                    groups.set(key, []);
                }
                groups.get(key).push(item);
            });

            this.suggestionListWrap.innerHTML = '';
            groups.forEach((items, groupLabel) => {
                const groupHeader = document.createElement('div');
                groupHeader.className = 'small fw-bold text-uppercase text-muted px-1 mt-2 mb-2 d-flex justify-content-between';
                groupHeader.innerHTML = `<span>${ns.escapeHtml(groupLabel)}</span><span>${items.length}</span>`;
                this.suggestionListWrap.appendChild(groupHeader);

                items.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'd-flex align-items-center justify-content-between gap-2 border rounded-3 p-2 mb-2 bg-body';

                    const isChecked = this.selectedSuggestionNames.has(item.name);
                    const salesBadge = item.sales_count > 0
                        ? `<span class="badge bg-success-subtle text-success ms-1">Đã bán ${item.sales_count}</span>`
                        : '';

                    row.innerHTML = `
                        <label class="d-flex align-items-center gap-2 flex-grow-1 mb-0" style="cursor: pointer; min-height: 44px;">
                            <input type="checkbox"
                                   class="form-check-input m-0 suggestion-multi-check"
                                   style="width: 20px; height: 20px;"
                                   ${isChecked ? 'checked' : ''}>
                            <div>
                                <div class="fw-semibold">${ns.escapeHtml(item.name)} ${salesBadge}</div>
                                <div class="small text-muted">Giá đề xuất: <strong>+${ns.formatCurrency(item.suggested_price)}</strong></div>
                            </div>
                        </label>
                        <button type="button"
                                class="btn btn-outline-primary fw-bold btn-quick-add-topping"
                                title="Thêm nhanh ${ns.escapeHtml(item.name)}"
                                style="min-width: 44px; min-height: 44px;">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    `;

                    row.querySelector('.suggestion-multi-check')?.addEventListener('change', (e) => {
                        if (e.target.checked) {
                            this.selectedSuggestionNames.add(item.name);
                        } else {
                            this.selectedSuggestionNames.delete(item.name);
                        }
                        this.updateBatchAddButton();
                    });

                    row.querySelector('.btn-quick-add-topping')?.addEventListener('click', () => {
                        const res = this.addTopping(item.name, item.suggested_price, false);
                        if (res.ok) {
                            this.selectedSuggestionNames.delete(item.name);
                            this.updateBatchAddButton();
                        }
                    });

                    this.suggestionListWrap.appendChild(row);
                });
            });

            this.updateBatchAddButton();
        }

        handleBatchAddSelected() {
            if (this.selectedSuggestionNames.size === 0) {
                return;
            }
            let addedCount = 0;
            this.suggestionItems.forEach((item) => {
                if (this.selectedSuggestionNames.has(item.name)) {
                    const res = this.addTopping(item.name, item.suggested_price, false);
                    if (res.ok) {
                        addedCount++;
                    }
                }
            });
            this.selectedSuggestionNames.clear();
            this.updateBatchAddButton();
            if (addedCount > 0) {
                this.showNotice(this.toppingAlertEl, `Đã thêm nhanh ${addedCount} topping vào danh sách nháp.`, 'success');
            }
        }

        updateBatchAddButton() {
            if (!this.batchAddBtn || !this.batchAddCountEl) {
                return;
            }
            const count = this.selectedSuggestionNames.size;
            this.batchAddCountEl.textContent = String(count);
            this.batchAddBtn.disabled = count === 0;
        }

        showNotice(el, message, type = 'info') {
            if (!el) {
                return;
            }
            el.className = `alert alert-${type} py-2 px-3 small mb-3`;
            el.textContent = message;
            el.classList.remove('d-none');
        }

        clearNotice(el) {
            if (!el) {
                return;
            }
            el.classList.add('d-none');
            el.textContent = '';
        }
    }

    ns.ToppingDraftManager = ToppingDraftManager;
})(window);

