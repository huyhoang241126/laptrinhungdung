/**
 * SizeOptionDraftManager
 * Quản lý nháp (draft state) cho khối "Cấu hình Size (Nháp)" và khối "Tùy chọn Mức đường & Mức đá":
 * - Chip gợi ý Size bấm 1 chạm theo danh mục & tên món, ẩn các size đã thêm, hỗ trợ áp dụng cả bộ.
 * - Ô nhập Size mới có autocomplete (debounce 300ms) và cho phép sửa giá trước khi thêm.
 * - Không tự ý ghi đè/xóa size đã nhập tay khi đổi danh mục; hiện banner hỏi Áp dụng / Bỏ qua khi khác biệt.
 * - Công tắc Đường & Đá tự bật/tắt theo danh mục (không ghi đè nếu người dùng đã tự chỉnh tay),
 *   hiển thị chip chỉnh được cho từng mức (bật/tắt, chọn mặc định, thêm mức mới).
 */
(function (global) {
    'use strict';

    const ns = (global.MenuBuilder = global.MenuBuilder || {});
    const MAX_SIZES = 6;

    class SizeOptionDraftManager {
        constructor(options) {
            this.suggestionService = options.suggestionService;
            this.getDishContext = options.getDishContext; // () => ({ dish, category, categoryName })
            this.onDirty = typeof options.onDirty === 'function' ? options.onDirty : () => {};

            this.sizes = Array.isArray(options.initialSizes) ? options.initialSizes : [];
            this.suggestedSizes = [];
            this.suggestedMeta = {};
            this.autocompleteItems = [];
            this.activeAutocompleteIdx = -1;
            this.sizeChipsFetchController = null;
            this.sizeAutocompleteController = null;
            this.optionsFetchController = null;
            this.bannerDismissedKey = null;

            // Theo dõi quyền điều khiển công tắc Đường & Đá (chỉ tự bật/tắt khi user chưa tự chỉnh)
            this.userManuallyToggledSugarIce = false;

            const defaults = ns.getOfflineOptionSuggestions('', '');
            this.sugarLevels = defaults.levels.map((l, idx) => ({
                id: `sg-${idx}`,
                name: l.name,
                shortLabel: l.shortLabel || l.name,
                enabled: true,
                is_default: Boolean(l.isDefault),
            }));
            this.iceLevels = defaults.iceLevels.map((l, idx) => ({
                id: `ic-${idx}`,
                name: l.name,
                shortLabel: l.shortLabel || l.name,
                enabled: true,
                is_default: Boolean(l.isDefault),
            }));

            this.cacheElements();
            this.bindEvents();
            this.syncHiddenInputs();
            this.renderSizes();
            this.renderSugarIceLevels();
            this.handleContextChange(this.getDishContext());
        }

        cacheElements() {
            this.hiddenSizesInput = document.getElementById('draftSizesInput');
            this.hiddenSugarInput = document.getElementById('draftSugarLevelsInput');
            this.hiddenIceInput = document.getElementById('draftIceLevelsInput');

            // Size draft
            this.sizeCountBadge = document.getElementById('draftSizeCount');
            this.sizeAlertEl = document.getElementById('draftSizeNotice');
            this.sizesListEl = document.getElementById('draftSizesList');
            this.mismatchBannerEl = document.getElementById('sizeCategoryMismatchBanner');
            this.mismatchBannerTextEl = document.getElementById('sizeCategoryMismatchText');
            this.mismatchApplyBtn = document.getElementById('sizeCategoryApplyBtn');
            this.mismatchDismissBtn = document.getElementById('sizeCategoryDismissBtn');

            // Thêm Size mới + autocomplete + chips
            this.newSizeNameInput = document.getElementById('newSizeNameInput');
            this.newSizePriceInput = document.getElementById('newSizePriceInput');
            this.addSizeBtn = document.getElementById('addSizeBtn');
            this.sizeAutocompleteBox = document.getElementById('sizeAutocompleteDropdown');
            this.sizeChipsContainer = document.getElementById('sizeSuggestionChipsContainer');
            this.applySuggestedSetBtn = document.getElementById('applySuggestedSizeSetBtn');
            this.sizeSuggestionReasonEl = document.getElementById('sizeSuggestionMetaHint');

            // Đường & Đá thông minh
            this.includeSugarIceCheckbox = document.getElementById('includeSugarIceCheckbox');
            this.sugarIceReasonEl = document.getElementById('sugarIceReasonText');
            this.sugarIceCustomizePanel = document.getElementById('sugarIceCustomizePanel');
            this.sugarChipsContainer = document.getElementById('sugarLevelChipsContainer');
            this.iceChipsContainer = document.getElementById('iceLevelChipsContainer');
            this.newSugarLevelInput = document.getElementById('newSugarLevelInput');
            this.addSugarLevelBtn = document.getElementById('addSugarLevelBtn');
            this.newIceLevelInput = document.getElementById('newIceLevelInput');
            this.addIceLevelBtn = document.getElementById('addIceLevelBtn');
        }

        bindEvents() {
            this.addSizeBtn?.addEventListener('click', () => this.handleAddSizeFromInputs());
            [this.newSizeNameInput, this.newSizePriceInput].forEach((el) => {
                el?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        if (this.isAutocompleteOpen() && this.activeAutocompleteIdx >= 0 && e.target === this.newSizeNameInput) {
                            e.preventDefault();
                            this.fillSizeInputs(this.autocompleteItems[this.activeAutocompleteIdx]);
                            this.closeAutocomplete();
                            return;
                        }
                        e.preventDefault();
                        this.handleAddSizeFromInputs();
                    }
                });
            });

            // Autocomplete ô "Thêm Size mới" (debounce 300ms)
            const debouncedSizeAutocomplete = ns.debounce(() => {
                this.fetchSizeAutocomplete(this.newSizeNameInput?.value || '');
            }, 300);

            this.newSizeNameInput?.addEventListener('input', debouncedSizeAutocomplete);
            this.newSizeNameInput?.addEventListener('focus', () => {
                this.fetchSizeAutocomplete(this.newSizeNameInput?.value || '');
            });
            this.newSizeNameInput?.addEventListener('keydown', (e) => {
                if (!this.isAutocompleteOpen()) {
                    return;
                }
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.activeAutocompleteIdx = Math.min(this.autocompleteItems.length - 1, this.activeAutocompleteIdx + 1);
                    this.highlightAutocomplete();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.activeAutocompleteIdx = Math.max(0, this.activeAutocompleteIdx - 1);
                    this.highlightAutocomplete();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    this.closeAutocomplete();
                }
            });

            document.addEventListener('click', (e) => {
                if (!this.sizeAutocompleteBox || !this.newSizeNameInput) {
                    return;
                }
                if (!this.sizeAutocompleteBox.contains(e.target) && e.target !== this.newSizeNameInput) {
                    this.closeAutocomplete();
                }
            });

            this.applySuggestedSetBtn?.addEventListener('click', () => this.applySuggestedSet(false));
            this.mismatchApplyBtn?.addEventListener('click', () => this.applySuggestedSet(true));
            this.mismatchDismissBtn?.addEventListener('click', () => {
                const ctx = this.getDishContext();
                this.bannerDismissedKey = `${ctx.category || ''}|${this.suggestedMeta.categoryGroup || ''}`;
                this.mismatchBannerEl?.classList.add('d-none');
            });

            // Công tắc Đường & Đá: đánh dấu user đã tự thao tác để không ghi đè khi đổi danh mục
            this.includeSugarIceCheckbox?.addEventListener('change', () => {
                this.userManuallyToggledSugarIce = true;
                this.updateSugarIcePanelVisibility();
                this.syncHiddenInputs();
                this.onDirty();
            });

            // Thêm mức đường / mức đá mới trên chip
            this.addSugarLevelBtn?.addEventListener('click', () => this.handleAddCustomLevel('sugar'));
            this.newSugarLevelInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.handleAddCustomLevel('sugar');
                }
            });

            this.addIceLevelBtn?.addEventListener('click', () => this.handleAddCustomLevel('ice'));
            this.newIceLevelInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    this.handleAddCustomLevel('ice');
                }
            });
        }

        /**
         * Nạp danh sách Size khi chọn một gợi ý món từ autocomplete tên món.
         */
        applySuggestedOptions(sizes = []) {
            this.sizes = (Array.isArray(sizes) ? sizes : []).slice(0, MAX_SIZES).map((s, idx) => ({
                id: `sz-${Date.now()}-${idx}-${Math.random().toString(36).slice(2, 6)}`,
                name: String(s.name || '').trim(),
                extra_price: Math.max(0, Number.parseInt(s.extra_price, 10) || 0),
                is_default: Boolean(s.is_default),
            })).filter((s) => s.name !== '');

            if (this.sizes.length > 0 && !this.sizes.some((s) => s.is_default)) {
                this.sizes[0].is_default = true;
            }

            this.clearNotice(this.sizeAlertEl);
            this.mismatchBannerEl?.classList.add('d-none');
            this.syncHiddenInputs();
            this.renderSizes();
            this.renderSizeChips();
        }

        /**
         * Phản ứng khi người dùng đổi danh mục hoặc chọn/nhập tên món mới.
         * Không bao giờ tự ý xóa các Size người dùng đã nhập tay.
         */
        async handleContextChange(ctx = null) {
            const context = ctx || this.getDishContext();
            await Promise.all([
                this.loadSizeSuggestions(context),
                this.loadOptionSuggestions(context),
            ]);
        }

        async loadSizeSuggestions(context) {
            if (!this.sizeChipsContainer) {
                return;
            }

            if (this.sizeChipsFetchController) {
                this.sizeChipsFetchController.abort();
            }
            this.sizeChipsFetchController = new AbortController();

            this.sizeChipsContainer.innerHTML = `
                <div class="text-muted small py-1">
                    <span class="spinner-border spinner-border-sm me-1"></span>Đang tải gợi ý size...
                </div>
            `;

            try {
                const payload = await this.suggestionService.fetchSizes(
                    {
                        category: context.category || context.categoryName || '',
                        dish: context.dish || '',
                    },
                    this.sizeChipsFetchController.signal
                );
                this.suggestedSizes = Array.isArray(payload.data) ? payload.data : [];
                this.suggestedMeta = payload.meta || {};
                this.renderSizeChips();
                this.evaluateCategoryMismatchBanner(context);
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                // Fallback offline khi API lỗi / mất mạng
                const fallback = ns.getOfflineSizeSuggestions(context.categoryName || context.category || '', context.dish || '');
                this.suggestedSizes = fallback.data;
                this.suggestedMeta = fallback.meta;
                this.renderSizeChips();
                this.evaluateCategoryMismatchBanner(context);
                if (this.sizeSuggestionReasonEl) {
                    this.sizeSuggestionReasonEl.innerHTML = `
                        <span class="text-warning-emphasis">
                            <i class="bi bi-wifi-off me-1"></i>Đang dùng gợi ý mặc định offline.
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1" id="retrySizeChipsBtn">Thử tải lại</button>
                        </span>
                    `;
                    document.getElementById('retrySizeChipsBtn')?.addEventListener('click', () => this.loadSizeSuggestions(context));
                }
            }
        }

        async loadOptionSuggestions(context) {
            if (this.optionsFetchController) {
                this.optionsFetchController.abort();
            }
            this.optionsFetchController = new AbortController();

            let payload;
            try {
                payload = await this.suggestionService.fetchOptions(
                    {
                        category: context.category || context.categoryName || '',
                        dish: context.dish || '',
                    },
                    this.optionsFetchController.signal
                );
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                payload = ns.getOfflineOptionSuggestions(context.categoryName || context.category || '', context.dish || '');
            }

            if (this.sugarIceReasonEl) {
                this.sugarIceReasonEl.textContent = payload.reason || '';
            }

            // Chỉ tự động bật/tắt công tắc nếu người dùng CHƯA tự tay chỉnh trước đó
            if (!this.userManuallyToggledSugarIce && this.includeSugarIceCheckbox) {
                this.includeSugarIceCheckbox.checked = Boolean(payload.sugarIce);
                this.updateSugarIcePanelVisibility();
                this.syncHiddenInputs();
            }
        }

        evaluateCategoryMismatchBanner(context) {
            if (!this.mismatchBannerEl || !this.mismatchBannerTextEl) {
                return;
            }
            if (this.sizes.length === 0 || this.suggestedSizes.length === 0) {
                this.mismatchBannerEl.classList.add('d-none');
                return;
            }

            const key = `${context.category || ''}|${this.suggestedMeta.categoryGroup || ''}`;
            if (this.bannerDismissedKey === key) {
                this.mismatchBannerEl.classList.add('d-none');
                return;
            }

            const suggestedNorms = new Set(this.suggestedSizes.slice(0, 4).map((s) => ns.normalizeText(s.name)));
            const currentNorms = this.sizes.map((s) => ns.normalizeText(s.name));
            const matches = currentNorms.filter((n) => suggestedNorms.has(n)).length;
            const overlapRatio = currentNorms.length > 0 ? matches / currentNorms.length : 1;

            if (overlapRatio < 0.5) {
                const label = context.categoryName || this.suggestedMeta.category || 'danh mục mới';
                this.mismatchBannerTextEl.textContent = `Có gợi ý size phù hợp hơn cho "${label}".`;
                this.mismatchBannerEl.classList.remove('d-none');
            } else {
                this.mismatchBannerEl.classList.add('d-none');
            }
        }

        renderSizeChips() {
            if (!this.sizeChipsContainer) {
                return;
            }

            if (this.sizeSuggestionReasonEl && !this.suggestedMeta.offlineFallback) {
                if (this.suggestedMeta.hasHistoricalPricing && this.suggestedMeta.averageStep > 0) {
                    this.sizeSuggestionReasonEl.textContent = `Chênh giá trung bình trong danh mục: +${ns.formatCurrency(this.suggestedMeta.averageStep)} / bậc size.`;
                } else {
                    const groupName = this.suggestedMeta.categoryGroup === 'bakery'
                        ? 'Bánh ngọt'
                        : (this.suggestedMeta.categoryGroup === 'food' ? 'Món ăn' : 'Đồ uống');
                    this.sizeSuggestionReasonEl.textContent = `Gợi ý mặc định theo nhóm ${groupName} (bấm chip để thêm nhanh, hoặc bấm biểu tượng bút để sửa trước khi thêm).`;
                }
            }

            const addedSet = new Set(this.sizes.map((s) => ns.normalizeText(s.name)));
            const available = this.suggestedSizes.filter((s) => !addedSet.has(ns.normalizeText(s.name)));

            if (this.applySuggestedSetBtn) {
                this.applySuggestedSetBtn.classList.toggle('d-none', available.length === 0 || this.sizes.length >= MAX_SIZES);
            }

            if (this.suggestedSizes.length === 0) {
                this.sizeChipsContainer.innerHTML = '<span class="small text-muted">Không có chip gợi ý nào.</span>';
                return;
            }

            if (available.length === 0) {
                this.sizeChipsContainer.innerHTML = '<span class="small text-success"><i class="bi bi-check2-circle me-1"></i>Đã thêm đầy đủ các size gợi ý.</span>';
                return;
            }

            this.sizeChipsContainer.innerHTML = '';
            available.forEach((item) => {
                const wrap = document.createElement('div');
                wrap.className = 'btn-group';
                wrap.setAttribute('role', 'group');

                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'btn btn-outline-secondary text-start d-flex flex-column justify-content-center px-3 py-1';
                addBtn.style.minHeight = '44px';
                addBtn.innerHTML = `
                    <span class="fw-semibold small">+ ${ns.escapeHtml(item.name)} (+${ns.formatCurrency(item.extraPrice)})</span>
                    <span class="text-muted" style="font-size: 0.72rem;">${ns.escapeHtml(item.reason || '')}</span>
                `;
                addBtn.addEventListener('click', () => {
                    this.addSize(item.name, item.extraPrice);
                });

                const prefillBtn = document.createElement('button');
                prefillBtn.type = 'button';
                prefillBtn.className = 'btn btn-outline-secondary d-flex align-items-center justify-content-center px-2';
                prefillBtn.style.minWidth = '40px';
                prefillBtn.style.minHeight = '44px';
                prefillBtn.title = `Điền "${item.name}" vào ô nhập để sửa giá trước khi thêm`;
                prefillBtn.innerHTML = '<i class="bi bi-pencil-square"></i>';
                prefillBtn.addEventListener('click', () => {
                    this.fillSizeInputs(item);
                });

                wrap.appendChild(addBtn);
                wrap.appendChild(prefillBtn);
                this.sizeChipsContainer.appendChild(wrap);
            });
        }

        fillSizeInputs(item) {
            if (!item) {
                return;
            }
            if (this.newSizeNameInput) {
                this.newSizeNameInput.value = item.name || '';
                this.newSizeNameInput.focus();
            }
            if (this.newSizePriceInput) {
                this.newSizePriceInput.value = String(Math.max(0, Number.parseInt(item.extraPrice, 10) || 0));
            }
        }

        applySuggestedSet(replaceExisting = false) {
            if (this.suggestedSizes.length === 0) {
                return;
            }

            if (replaceExisting) {
                this.sizes = [];
            }

            let added = 0;
            this.suggestedSizes.slice(0, 4).forEach((item) => {
                if (this.sizes.length >= MAX_SIZES) {
                    return;
                }
                const norm = ns.normalizeText(item.name);
                if (!this.sizes.some((s) => ns.normalizeText(s.name) === norm)) {
                    this.sizes.push({
                        id: `sz-${Date.now()}-${added}-${Math.random().toString(36).slice(2, 6)}`,
                        name: item.name,
                        extra_price: Math.max(0, Number.parseInt(item.extraPrice, 10) || 0),
                        is_default: this.sizes.length === 0,
                    });
                    added++;
                }
            });

            this.mismatchBannerEl?.classList.add('d-none');
            this.clearNotice(this.sizeAlertEl);
            this.syncHiddenInputs();
            this.renderSizes();
            this.renderSizeChips();

            if (added > 0) {
                this.onDirty();
                this.showNotice(this.sizeAlertEl, `Đã áp dụng ${added} size gợi ý vào danh sách nháp.`, 'success');
            }
        }

        async fetchSizeAutocomplete(query) {
            if (!this.sizeAutocompleteBox) {
                return;
            }
            if (this.sizeAutocompleteController) {
                this.sizeAutocompleteController.abort();
            }
            this.sizeAutocompleteController = new AbortController();

            const ctx = this.getDishContext();
            try {
                const payload = await this.suggestionService.fetchSizes(
                    {
                        category: ctx.category || ctx.categoryName || '',
                        dish: ctx.dish || '',
                        search: query,
                    },
                    this.sizeAutocompleteController.signal
                );
                this.autocompleteItems = Array.isArray(payload.data) ? payload.data : [];
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                const fallback = ns.getOfflineSizeSuggestions(ctx.categoryName || ctx.category || '', ctx.dish || '', query);
                this.autocompleteItems = fallback.data;
            }

            this.renderAutocomplete(query);
        }

        renderAutocomplete(query) {
            if (!this.sizeAutocompleteBox) {
                return;
            }
            const addedSet = new Set(this.sizes.map((s) => ns.normalizeText(s.name)));
            const items = this.autocompleteItems.filter((i) => !addedSet.has(ns.normalizeText(i.name)));
            this.autocompleteItems = items;
            this.activeAutocompleteIdx = items.length > 0 ? 0 : -1;

            if (items.length === 0) {
                if (String(query).trim() === '') {
                    this.closeAutocomplete();
                    return;
                }
                this.sizeAutocompleteBox.classList.remove('d-none');
                this.sizeAutocompleteBox.innerHTML = `
                    <div class="p-2 small text-muted">Không có size mẫu khớp "${ns.escapeHtml(query)}". Nhập giá rồi bấm Thêm Size.</div>
                `;
                return;
            }

            this.sizeAutocompleteBox.classList.remove('d-none');
            this.sizeAutocompleteBox.innerHTML = '';
            items.forEach((item, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `list-group-item list-group-item-action py-2 px-3 size-ac-item ${idx === this.activeAutocompleteIdx ? 'active' : ''}`;
                btn.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold">${ns.escapeHtml(item.name)}</span>
                        <span class="small fw-bold">+${ns.formatCurrency(item.extraPrice)}</span>
                    </div>
                    <div class="small opacity-75">${ns.escapeHtml(item.reason || '')}</div>
                `;
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    this.fillSizeInputs(item);
                    this.closeAutocomplete();
                });
                this.sizeAutocompleteBox.appendChild(btn);
            });
        }

        isAutocompleteOpen() {
            return Boolean(this.sizeAutocompleteBox && !this.sizeAutocompleteBox.classList.contains('d-none'));
        }

        closeAutocomplete() {
            if (!this.sizeAutocompleteBox) {
                return;
            }
            this.sizeAutocompleteBox.classList.add('d-none');
            this.activeAutocompleteIdx = -1;
        }

        highlightAutocomplete() {
            if (!this.sizeAutocompleteBox) {
                return;
            }
            this.sizeAutocompleteBox.querySelectorAll('.size-ac-item').forEach((el, idx) => {
                el.classList.toggle('active', idx === this.activeAutocompleteIdx);
            });
        }

        handleAddSizeFromInputs() {
            const name = String(this.newSizeNameInput?.value || '').trim();
            const rawPrice = this.newSizePriceInput?.value;
            const ok = this.addSize(name, rawPrice);
            if (ok) {
                if (this.newSizeNameInput) {
                    this.newSizeNameInput.value = '';
                }
                if (this.newSizePriceInput) {
                    this.newSizePriceInput.value = String(this.suggestedMeta.averageStep > 0 ? this.suggestedMeta.averageStep : 5000);
                }
                this.closeAutocomplete();
            } else {
                this.newSizeNameInput?.focus();
            }
        }

        addSize(name, extraPrice = 0) {
            const trimmed = String(name || '').trim();
            const parsedPrice = Number.parseInt(extraPrice, 10);

            if (this.sizes.length >= MAX_SIZES) {
                this.showNotice(this.sizeAlertEl, `Mỗi món chỉ được cấu hình tối đa ${MAX_SIZES} size.`, 'danger');
                return false;
            }
            if (trimmed === '') {
                this.showNotice(this.sizeAlertEl, 'Vui lòng nhập tên Size (VD: Size M, Size L).', 'danger');
                return false;
            }
            if (Number.isNaN(parsedPrice) || parsedPrice < 0) {
                this.showNotice(this.sizeAlertEl, 'Giá cộng thêm của Size phải >= 0đ.', 'danger');
                return false;
            }

            const norm = ns.normalizeText(trimmed);
            if (this.sizes.some((s) => ns.normalizeText(s.name) === norm)) {
                this.showNotice(this.sizeAlertEl, `Size "${trimmed}" đã tồn tại.`, 'danger');
                return false;
            }

            this.sizes.push({
                id: `sz-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                name: trimmed,
                extra_price: parsedPrice,
                is_default: this.sizes.length === 0,
            });

            this.clearNotice(this.sizeAlertEl);
            this.syncHiddenInputs();
            this.renderSizes();
            this.renderSizeChips();
            this.onDirty();
            return true;
        }

        removeSize(index) {
            const removed = this.sizes[index];
            if (!removed) {
                return;
            }
            this.sizes.splice(index, 1);

            if (removed.is_default && this.sizes.length > 0 && !this.sizes.some((s) => s.is_default)) {
                this.sizes[0].is_default = true;
                this.showNotice(
                    this.sizeAlertEl,
                    `Đã xóa Size mặc định "${removed.name}" và tự động chuyển mặc định sang "${this.sizes[0].name}".`,
                    'warning'
                );
            }

            this.syncHiddenInputs();
            this.renderSizes();
            this.renderSizeChips();
            this.onDirty();
        }

        renderSizes() {
            if (!this.sizesListEl) {
                return;
            }
            if (this.sizeCountBadge) {
                this.sizeCountBadge.textContent = `${this.sizes.length} size`;
            }

            if (this.sizes.length === 0) {
                this.sizesListEl.innerHTML = `
                    <div class="d-flex align-items-center gap-2 p-3 rounded-3 border bg-body-tertiary text-muted small">
                        <i class="bi bi-tag fs-5"></i>
                        <span><strong>Món bán theo giá gốc</strong> (không chia size). Bấm một chip bên dưới để thêm nhanh Size nếu cần.</span>
                    </div>
                `;
                return;
            }

            this.sizesListEl.innerHTML = '';
            this.sizes.forEach((size, index) => {
                const row = document.createElement('div');
                row.className = `d-flex flex-wrap align-items-center gap-2 border rounded-3 p-2 mb-2 ${size.is_default ? 'border-warning bg-warning-subtle bg-opacity-10' : 'bg-body'}`;
                row.innerHTML = `
                    <input type="text"
                           class="form-control form-control-sm flex-grow-1 draft-size-name fw-semibold"
                           style="min-width: 110px; min-height: 44px;"
                           value="${ns.escapeHtml(size.name)}"
                           required>
                    <div class="input-group input-group-sm" style="width: 132px;">
                        <input type="number"
                               class="form-control text-end fw-semibold draft-size-price"
                               style="min-height: 44px;"
                               min="0"
                               step="1000"
                               value="${size.extra_price}">
                        <span class="input-group-text">đ</span>
                    </div>
                    <div class="form-check mb-0 px-2 d-flex align-items-center gap-1" style="min-height: 44px;">
                        <input class="form-check-input draft-size-default"
                               type="radio"
                               name="draft_size_default_radio"
                               id="szDef-${ns.escapeHtml(size.id)}"
                               ${size.is_default ? 'checked' : ''}>
                        <label class="form-check-label small fw-semibold" for="szDef-${ns.escapeHtml(size.id)}">Mặc định</label>
                    </div>
                    <button type="button"
                            class="btn btn-sm btn-outline-danger btn-remove-size"
                            title="Xóa size"
                            style="min-width: 44px; min-height: 44px;">
                        <i class="bi bi-x-lg"></i>
                    </button>
                `;

                row.querySelector('.draft-size-name')?.addEventListener('input', (e) => {
                    const nextName = e.target.value;
                    const normNext = ns.normalizeText(nextName);
                    const dup = normNext !== '' && this.sizes.some(
                        (other, otherIdx) => otherIdx !== index && ns.normalizeText(other.name) === normNext
                    );
                    if (dup) {
                        e.target.classList.add('is-invalid');
                        this.showNotice(this.sizeAlertEl, `Tên size "${nextName.trim()}" bị trùng trong cùng một món.`, 'danger');
                    } else {
                        e.target.classList.remove('is-invalid');
                        this.clearNotice(this.sizeAlertEl);
                    }
                    this.sizes[index].name = nextName;
                    this.syncHiddenInputs();
                    this.renderSizeChips();
                    this.onDirty();
                });

                row.querySelector('.draft-size-price')?.addEventListener('input', (e) => {
                    const val = Number.parseInt(e.target.value, 10);
                    if (Number.isNaN(val) || val < 0) {
                        e.target.classList.add('is-invalid');
                        this.sizes[index].extra_price = -1;
                    } else {
                        e.target.classList.remove('is-invalid');
                        this.sizes[index].extra_price = val;
                    }
                    this.syncHiddenInputs();
                    this.onDirty();
                });

                row.querySelector('.draft-size-default')?.addEventListener('change', () => {
                    this.sizes.forEach((s, i) => {
                        s.is_default = i === index;
                    });
                    this.syncHiddenInputs();
                    this.renderSizes();
                    this.onDirty();
                });

                row.querySelector('.btn-remove-size')?.addEventListener('click', () => this.removeSize(index));
                this.sizesListEl.appendChild(row);
            });
        }

        // =====================================================================
        // ĐƯỜNG & ĐÁ DẠNG CHIP CHỈNH ĐƯỢC
        // =====================================================================
        updateSugarIcePanelVisibility() {
            if (!this.sugarIceCustomizePanel || !this.includeSugarIceCheckbox) {
                return;
            }
            this.sugarIceCustomizePanel.classList.toggle('d-none', !this.includeSugarIceCheckbox.checked);
        }

        handleAddCustomLevel(kind) {
            const isSugar = kind === 'sugar';
            const input = isSugar ? this.newSugarLevelInput : this.newIceLevelInput;
            const list = isSugar ? this.sugarLevels : this.iceLevels;
            const raw = String(input?.value || '').trim();
            if (!raw) {
                return;
            }
            const norm = ns.normalizeText(raw);
            if (list.some((item) => ns.normalizeText(item.name) === norm)) {
                this.showNotice(this.sizeAlertEl, `Mức "${raw}" đã tồn tại.`, 'warning');
                return;
            }

            list.push({
                id: `${kind}-${Date.now()}`,
                name: raw,
                shortLabel: raw,
                enabled: true,
                is_default: list.every((l) => !l.enabled),
            });

            if (input) {
                input.value = '';
            }
            this.clearNotice(this.sizeAlertEl);
            this.syncHiddenInputs();
            this.renderSugarIceLevels();
            this.onDirty();
        }

        renderSugarIceLevels() {
            this.renderLevelGroup(this.sugarChipsContainer, this.sugarLevels, 'sugar');
            this.renderLevelGroup(this.iceChipsContainer, this.iceLevels, 'ice');
        }

        renderLevelGroup(container, list, kind) {
            if (!container) {
                return;
            }
            container.innerHTML = '';

            list.forEach((item, index) => {
                const chip = document.createElement('div');
                chip.className = `btn-group btn-group-sm ${item.enabled ? '' : 'opacity-50'}`;

                const toggleBtn = document.createElement('button');
                toggleBtn.type = 'button';
                toggleBtn.className = `btn ${item.enabled ? 'btn-coffee' : 'btn-outline-secondary'}`;
                toggleBtn.style.minHeight = '40px';
                toggleBtn.title = item.enabled ? 'Bấm để bỏ chọn mức này' : 'Bấm để bật lại mức này';
                toggleBtn.innerHTML = `
                    <i class="bi ${item.enabled ? 'bi-check2' : 'bi-slash-circle'} me-1"></i>${ns.escapeHtml(item.shortLabel || item.name)}
                `;
                toggleBtn.addEventListener('click', () => {
                    item.enabled = !item.enabled;
                    if (!item.enabled && item.is_default) {
                        item.is_default = false;
                        const firstActive = list.find((x) => x.enabled);
                        if (firstActive) {
                            firstActive.is_default = true;
                        }
                    } else if (item.enabled && !list.some((x) => x.enabled && x.is_default)) {
                        item.is_default = true;
                    }
                    this.syncHiddenInputs();
                    this.renderLevelGroup(container, list, kind);
                    this.onDirty();
                });

                chip.appendChild(toggleBtn);

                if (item.enabled) {
                    const defBtn = document.createElement('button');
                    defBtn.type = 'button';
                    defBtn.className = `btn ${item.is_default ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary'}`;
                    defBtn.style.minHeight = '40px';
                    defBtn.title = 'Đặt làm mặc định';
                    defBtn.innerHTML = item.is_default ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                    defBtn.addEventListener('click', () => {
                        list.forEach((x, idx) => {
                            x.is_default = idx === index;
                        });
                        this.syncHiddenInputs();
                        this.renderLevelGroup(container, list, kind);
                        this.onDirty();
                    });
                    chip.appendChild(defBtn);
                }

                container.appendChild(chip);
            });
        }

        // =====================================================================
        // PAYLOAD & VALIDATION
        // =====================================================================
        getSizesPayload() {
            return this.sizes.map((item, idx) => ({
                name: String(item.name || '').trim(),
                extra_price: Number.parseInt(item.extra_price, 10),
                is_default: Boolean(item.is_default),
                sort_order: idx + 1,
            }));
        }

        getSugarPayload() {
            return this.sugarLevels
                .filter((item) => item.enabled)
                .map((item, idx) => ({
                    name: item.name,
                    extra_price: 0,
                    is_default: Boolean(item.is_default),
                    sort_order: idx + 1,
                }));
        }

        getIcePayload() {
            return this.iceLevels
                .filter((item) => item.enabled)
                .map((item, idx) => ({
                    name: item.name,
                    extra_price: 0,
                    is_default: Boolean(item.is_default),
                    sort_order: idx + 1,
                }));
        }

        syncHiddenInputs() {
            if (this.hiddenSizesInput) {
                this.hiddenSizesInput.value = JSON.stringify(this.getSizesPayload());
            }
            if (this.hiddenSugarInput) {
                this.hiddenSugarInput.value = JSON.stringify(this.getSugarPayload());
            }
            if (this.hiddenIceInput) {
                this.hiddenIceInput.value = JSON.stringify(this.getIcePayload());
            }
        }

        validateDraft() {
            const errors = [];
            if (this.sizes.length > MAX_SIZES) {
                errors.push(`Mỗi món chỉ được cấu hình tối đa ${MAX_SIZES} size.`);
            }

            const seen = new Set();
            this.sizes.forEach((item, index) => {
                const name = String(item.name || '').trim();
                const norm = ns.normalizeText(name);
                const price = Number(item.extra_price);

                if (name === '') {
                    errors.push(`Size thứ ${index + 1} đang để trống tên.`);
                } else if (seen.has(norm)) {
                    errors.push(`Không được trùng tên size "${name}" trong cùng một món.`);
                } else {
                    seen.add(norm);
                }

                if (!Number.isFinite(price) || price < 0) {
                    errors.push(`Giá thêm của Size "${name || `#${index + 1}`}" phải lớn hơn hoặc bằng 0đ.`);
                }
            });

            return errors;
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

    ns.MAX_SIZES = MAX_SIZES;
    ns.SizeOptionDraftManager = SizeOptionDraftManager;
})(window);

