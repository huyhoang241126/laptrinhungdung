/**
 * DishFormController
 * Điều khiển form Tạo món:
 * - Gợi ý autocomplete khi gõ tên món (debounce ~300ms + keyboard Arrow/Enter/Esc)
 * - Tự điền danh mục, mô tả ngắn, khoảng giá tham khảo, size & topping (vẫn cho phép sửa tự do)
 * - Cảnh báo khi thoát nếu có thay đổi chưa lưu (beforeunload + chặn click liên kết)
 * - Gửi 1 request duy nhất chứa cả món + draft toppings + draft sizes (giữ nguyên draft nếu mất mạng/lỗi)
 */
(function (global) {
    'use strict';

    const ns = (global.MenuBuilder = global.MenuBuilder || {});

    class DishFormController {
        constructor(config) {
            this.form = document.getElementById(config.formId || 'createProductForm');
            if (!this.form) {
                return;
            }

            this.suggestionService = new ns.SuggestionService({
                dishesEndpoint: config.dishesEndpoint,
                toppingsEndpoint: config.toppingsEndpoint,
                sizesEndpoint: config.sizesEndpoint,
                optionsEndpoint: config.optionsEndpoint,
            });

            this.cacheElements();

            const getCtx = () => ({
                dish: this.nameInput?.value || '',
                category: this.categorySelect?.value || '',
                categoryName: this.categorySelect?.value
                    ? (this.categorySelect?.selectedOptions?.[0]?.text || '')
                    : '',
            });

            this.sizeOptionManager = new ns.SizeOptionDraftManager({
                suggestionService: this.suggestionService,
                initialSizes: config.initialSizes || [],
                getDishContext: getCtx,
                onDirty: () => this.markDirty(),
            });

            this.draftManager = new ns.ToppingDraftManager({
                suggestionService: this.suggestionService,
                initialToppings: config.initialToppings || [],
                getDishContext: getCtx,
                onDirty: () => this.markDirty(),
            });

            this.isDirty = false;
            this.isSubmitting = false;
            this.dishFetchController = null;
            this.dishSuggestions = [];
            this.activeDishIndex = -1;

            this.bindEvents();
        }

        cacheElements() {
            this.nameInput = document.getElementById('dishNameInput');
            this.categorySelect = document.getElementById('dishCategorySelect');
            this.categoryHintEl = document.getElementById('dishCategorySuggestionHint');
            this.descriptionInput = document.getElementById('dishDescriptionInput');
            this.priceInput = document.getElementById('dishPriceInput');
            this.priceRangeBadge = document.getElementById('dishPriceRangeHint');
            this.statusSelect = document.getElementById('dishStatusSelect');
            this.imageInput = document.getElementById('dishImageInput');
            this.includeSugarIceCheckbox = document.getElementById('includeSugarIceCheckbox');

            this.autocompleteBox = document.getElementById('dishAutocompleteDropdown');
            this.dishAlreadyExistsNotice = document.getElementById('dishAlreadyExistsNotice');

            this.submitBtn = document.getElementById('saveProductSubmitBtn');
            this.submitSpinner = document.getElementById('saveProductSpinner');
            this.submitErrorBox = document.getElementById('createProductErrorBox');
            this.dirtyIndicatorBadge = document.getElementById('unsavedChangesBadge');
        }

        bindEvents() {
            // Đánh dấu có thay đổi chưa lưu khi chỉnh sửa bất kỳ trường nào
            const dirtyFields = [
                this.nameInput,
                this.categorySelect,
                this.descriptionInput,
                this.priceInput,
                this.statusSelect,
                this.imageInput,
                this.includeSugarIceCheckbox,
            ];
            dirtyFields.forEach((field) => {
                field?.addEventListener('input', () => this.markDirty());
                field?.addEventListener('change', () => this.markDirty());
            });

            // Khi đổi danh mục -> cập nhật gợi ý Size, Đường/Đá và làm mới gợi ý Topping
            this.categorySelect?.addEventListener('change', () => {
                this.categoryHintEl?.classList.add('d-none');
                this.sizeOptionManager.handleContextChange();
                if (this.draftManager.isSuggestionPanelOpen()) {
                    this.draftManager.loadSuggestions();
                }
            });

            // Autocomplete tên món debounce 300ms + cập nhật gợi ý Size/Đường-Đá khi gõ tự do
            const debouncedDishLookup = ns.debounce(() => {
                this.fetchAndShowDishSuggestions(this.nameInput?.value || '');
                this.sizeOptionManager.handleContextChange();
            }, 300);

            this.nameInput?.addEventListener('input', () => {
                this.dishAlreadyExistsNotice?.classList.add('d-none');
                debouncedDishLookup();
            });

            this.nameInput?.addEventListener('focus', () => {
                if (this.nameInput && this.nameInput.value.trim().length >= 1) {
                    this.fetchAndShowDishSuggestions(this.nameInput.value);
                }
            });

            // Điều hướng bàn phím cho dropdown gợi ý món (ArrowUp / ArrowDown / Enter / Esc)
            this.nameInput?.addEventListener('keydown', (e) => {
                if (!this.isAutocompleteOpen()) {
                    return;
                }
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.activeDishIndex = Math.min(this.dishSuggestions.length - 1, this.activeDishIndex + 1);
                    this.highlightAutocompleteItem();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.activeDishIndex = Math.max(0, this.activeDishIndex - 1);
                    this.highlightAutocompleteItem();
                } else if (e.key === 'Enter' && this.activeDishIndex >= 0 && this.dishSuggestions[this.activeDishIndex]) {
                    e.preventDefault();
                    this.applyDishSuggestion(this.dishSuggestions[this.activeDishIndex]);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    this.closeAutocomplete();
                }
            });

            // Đóng dropdown khi bấm ra ngoài
            document.addEventListener('click', (e) => {
                if (!this.autocompleteBox || !this.nameInput) {
                    return;
                }
                if (!this.autocompleteBox.contains(e.target) && e.target !== this.nameInput) {
                    this.closeAutocomplete();
                }
            });

            // Cảnh báo "Bạn có thay đổi chưa lưu" khi đóng tab / chuyển hướng link nội bộ
            global.addEventListener('beforeunload', (e) => {
                if (this.isDirty && !this.isSubmitting) {
                    e.preventDefault();
                    e.returnValue = 'Bạn có thay đổi chưa lưu.';
                    return e.returnValue;
                }
                return undefined;
            });

            document.querySelectorAll('a[href]').forEach((link) => {
                link.addEventListener('click', (e) => {
                    if (!this.isDirty || this.isSubmitting) {
                        return;
                    }
                    const href = link.getAttribute('href') || '';
                    if (href === '' || href.startsWith('#') || link.hasAttribute('data-bs-toggle')) {
                        return;
                    }
                    const ok = global.confirm('Bạn có thay đổi chưa lưu. Bạn có chắc muốn rời khỏi trang này không?');
                    if (!ok) {
                        e.preventDefault();
                    }
                });
            });

            // Gửi một request duy nhất chứa cả món + danh sách topping & size
            this.form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitAtomicCreate();
            });
        }

        markDirty() {
            this.isDirty = true;
            this.dirtyIndicatorBadge?.classList.remove('d-none');
        }

        isAutocompleteOpen() {
            return Boolean(this.autocompleteBox && !this.autocompleteBox.classList.contains('d-none'));
        }

        closeAutocomplete() {
            if (!this.autocompleteBox) {
                return;
            }
            this.autocompleteBox.classList.add('d-none');
            this.activeDishIndex = -1;
        }

        async fetchAndShowDishSuggestions(query) {
            if (!this.autocompleteBox) {
                return;
            }

            if (this.dishFetchController) {
                this.dishFetchController.abort();
            }
            this.dishFetchController = new AbortController();

            this.autocompleteBox.classList.remove('d-none');
            this.autocompleteBox.innerHTML = `
                <div class="p-3 text-center text-muted small">
                    <span class="spinner-border spinner-border-sm me-2"></span>Đang tìm gợi ý món...
                </div>
            `;

            try {
                const payload = await this.suggestionService.fetchDishes(query, this.dishFetchController.signal);
                this.dishSuggestions = Array.isArray(payload.data) ? payload.data : [];
                this.activeDishIndex = this.dishSuggestions.length > 0 ? 0 : -1;
                this.renderDishSuggestions(query);
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                this.autocompleteBox.innerHTML = `
                    <div class="p-3 text-danger small d-flex justify-content-between align-items-center">
                        <span>${ns.escapeHtml(err.message || 'Lỗi tải gợi ý món.')}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="retryDishAutocompleteBtn">Thử lại</button>
                    </div>
                `;
                document.getElementById('retryDishAutocompleteBtn')?.addEventListener('click', () => {
                    this.fetchAndShowDishSuggestions(query);
                });
            }
        }

        renderDishSuggestions(query) {
            if (!this.autocompleteBox) {
                return;
            }
            if (this.dishSuggestions.length === 0) {
                this.autocompleteBox.innerHTML = `
                    <div class="p-3 text-muted small">
                        <div class="fw-semibold text-body mb-1">Không có món mẫu khớp "${ns.escapeHtml(query)}"</div>
                        Bạn vẫn có thể tiếp tục nhập tên món tự do và thêm topping theo danh mục ở bên cạnh.
                    </div>
                `;
                return;
            }

            this.autocompleteBox.innerHTML = '';
            this.dishSuggestions.forEach((dish, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `list-group-item list-group-item-action text-start py-2 px-3 dish-suggestion-item ${idx === this.activeDishIndex ? 'active' : ''}`;
                btn.dataset.index = String(idx);

                const priceRange = `${ns.formatCurrency(dish.price_min)} – ${ns.formatCurrency(dish.price_max)}`;
                const badgeClass = dish.source === 'existing'
                    ? 'bg-secondary-subtle text-dark'
                    : (dish.source === 'popular' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis');

                const toppingCount = Array.isArray(dish.toppings) ? dish.toppings.length : 0;

                btn.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold">${ns.escapeHtml(dish.name)}</div>
                            <div class="small opacity-75">
                                ${ns.escapeHtml(dish.category_name || dish.suggested_category_name)} &bull; Giá: ${priceRange}
                                ${toppingCount > 0 ? `&bull; ${toppingCount} topping kèm` : ''}
                            </div>
                        </div>
                        <span class="badge ${badgeClass} rounded-pill text-nowrap">${ns.escapeHtml(dish.source_label)}</span>
                    </div>
                `;

                btn.addEventListener('mousedown', (e) => {
                    // Dùng mousedown để chạy trước blur của ô input
                    e.preventDefault();
                    this.applyDishSuggestion(dish);
                });

                this.autocompleteBox.appendChild(btn);
            });
        }

        highlightAutocompleteItem() {
            if (!this.autocompleteBox) {
                return;
            }
            this.autocompleteBox.querySelectorAll('.dish-suggestion-item').forEach((el, idx) => {
                el.classList.toggle('active', idx === this.activeDishIndex);
                if (idx === this.activeDishIndex) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        applyDishSuggestion(dish) {
            if (!dish) {
                return;
            }

            if (this.nameInput) {
                this.nameInput.value = dish.name || '';
            }
            if (this.descriptionInput) {
                this.descriptionInput.value = dish.description || '';
            }
            if (this.priceInput && typeof dish.suggested_price === 'number') {
                this.priceInput.value = String(dish.suggested_price);
            }

            if (this.priceRangeBadge) {
                this.priceRangeBadge.textContent = `Khoảng giá tham khảo: ${ns.formatCurrency(dish.price_min)} – ${ns.formatCurrency(dish.price_max)}`;
                this.priceRangeBadge.classList.remove('d-none');
            }

            if (this.categorySelect && dish.category_id) {
                this.categorySelect.value = String(dish.category_id);
            }

            if (this.categoryHintEl) {
                if (dish.category_fallback && dish.suggested_category_name && dish.category_name !== dish.suggested_category_name) {
                    this.categoryHintEl.textContent = `Danh mục đề xuất "${dish.suggested_category_name}" chưa có trong thực đơn, hệ thống tạm chọn "${dish.category_name}". Bạn có thể đổi lại.`;
                    this.categoryHintEl.classList.remove('d-none');
                } else {
                    this.categoryHintEl.classList.add('d-none');
                }
            }

            if (this.dishAlreadyExistsNotice) {
                if (dish.already_exists) {
                    this.dishAlreadyExistsNotice.classList.remove('d-none');
                } else {
                    this.dishAlreadyExistsNotice.classList.add('d-none');
                }
            }

            // Điền sẵn Size & danh sách Topping gợi ý vào draft state (người dùng chỉnh sửa tùy ý)
            this.sizeOptionManager.applySuggestedOptions(dish.sizes || []);
            this.draftManager.applySuggestedToppings(dish.toppings || []);
            this.sizeOptionManager.handleContextChange();
            this.markDirty();
            this.closeAutocomplete();
        }

        validateBeforeSubmit() {
            const errors = [];
            const name = String(this.nameInput?.value || '').trim();
            const categoryId = String(this.categorySelect?.value || '').trim();
            const price = Number(this.priceInput?.value);

            if (name === '') {
                errors.push('Tên đồ uống là bắt buộc.');
            }
            if (categoryId === '') {
                errors.push('Vui lòng chọn danh mục đồ uống.');
            }
            if (this.priceInput?.value === '' || !Number.isFinite(price) || price < 0) {
                errors.push('Giá gốc phải là số lớn hơn hoặc bằng 0đ.');
            }

            return errors
                .concat(this.sizeOptionManager.validateDraft())
                .concat(this.draftManager.validateDraft());
        }

        async submitAtomicCreate() {
            if (this.isSubmitting) {
                return;
            }

            this.sizeOptionManager.syncHiddenInputs();
            this.draftManager.syncHiddenInputs();
            const clientErrors = this.validateBeforeSubmit();
            if (clientErrors.length > 0) {
                this.showSubmitErrors(clientErrors, false);
                return;
            }

            this.hideSubmitErrors();
            this.setSubmittingState(true);

            try {
                const formData = new FormData(this.form);
                formData.set('draft_toppings', JSON.stringify(this.draftManager.getToppingsPayload()));
                formData.set('draft_sizes', JSON.stringify(this.sizeOptionManager.getSizesPayload()));
                formData.set('draft_sugar_levels', JSON.stringify(this.sizeOptionManager.getSugarPayload()));
                formData.set('draft_ice_levels', JSON.stringify(this.sizeOptionManager.getIcePayload()));
                formData.set('include_sugar_ice', this.includeSugarIceCheckbox?.checked ? '1' : '0');

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(this.form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });

                const contentType = response.headers.get('content-type') || '';
                const data = contentType.includes('application/json') ? await response.json() : null;

                if (response.ok) {
                    this.isDirty = false;
                    this.isSubmitting = true;
                    global.location.href = data?.redirect_url || '/project/products';
                    return;
                }

                if (response.status === 422 && data?.errors) {
                    const messages = [];
                    Object.values(data.errors).forEach((arr) => {
                        if (Array.isArray(arr)) {
                            arr.forEach((m) => messages.push(String(m)));
                        }
                    });
                    this.showSubmitErrors(messages.length > 0 ? messages : [data.message || 'Dữ liệu chưa hợp lệ.'], false);
                } else {
                    const msg = data?.message || `Máy chủ phản hồi lỗi (HTTP ${response.status}). Bản nháp vẫn được giữ nguyên.`;
                    this.showSubmitErrors([msg], true);
                }
            } catch (err) {
                // Mất mạng / timeout: giữ nguyên 100% draft state và cho phép bấm "Thử lưu lại"
                this.showSubmitErrors(
                    ['Mất kết nối mạng hoặc không thể liên hệ máy chủ. Toàn bộ món & topping nháp vẫn được giữ nguyên, hãy kiểm tra kết nối rồi thử lại.'],
                    true
                );
            } finally {
                if (!this.isSubmitting) {
                    this.setSubmittingState(false);
                }
            }
        }

        setSubmittingState(submitting) {
            if (this.submitBtn) {
                this.submitBtn.disabled = submitting;
            }
            if (this.submitSpinner) {
                this.submitSpinner.classList.toggle('d-none', !submitting);
            }
        }

        showSubmitErrors(messages, allowRetry) {
            if (!this.submitErrorBox) {
                return;
            }
            const listHtml = messages.map((m) => `<li>${ns.escapeHtml(m)}</li>`).join('');
            const retryHtml = allowRetry
                ? `<div class="mt-2"><button type="button" class="btn btn-sm btn-danger" id="retrySaveProductBtn"><i class="bi bi-arrow-repeat me-1"></i>Thử lưu lại</button></div>`
                : '';

            this.submitErrorBox.innerHTML = `
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Chưa thể lưu món:</div>
                <ul class="mb-0 ps-3">${listHtml}</ul>
                ${retryHtml}
            `;
            this.submitErrorBox.classList.remove('d-none');
            this.submitErrorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });

            document.getElementById('retrySaveProductBtn')?.addEventListener('click', () => {
                this.submitAtomicCreate();
            });
        }

        hideSubmitErrors() {
            if (this.submitErrorBox) {
                this.submitErrorBox.classList.add('d-none');
                this.submitErrorBox.innerHTML = '';
            }
        }
    }

    ns.DishFormController = DishFormController;
})(window);

