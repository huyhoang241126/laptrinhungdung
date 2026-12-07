<input type="hidden" id="draftToppingsInput" name="draft_toppings" value="{{ old('draft_toppings', '[]') }}">
<input type="hidden" id="draftSizesInput" name="draft_sizes" value="{{ old('draft_sizes', '[]') }}">
<input type="hidden" id="draftSugarLevelsInput" name="draft_sugar_levels" value="{{ old('draft_sugar_levels', '[]') }}">
<input type="hidden" id="draftIceLevelsInput" name="draft_ice_levels" value="{{ old('draft_ice_levels', '[]') }}">

{{-- 1. Nhóm Size (bản nháp điền sẵn theo gợi ý hoặc tự thêm) --}}
<div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold"><i class="bi bi-arrows-angle-expand me-2"></i>Cấu hình Size (Nháp)</span>
            <span class="badge bg-dark ms-2" id="draftSizeCount">0 size</span>
        </div>
        <button type="button" id="applySuggestedSizeSetBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3" style="min-height: 38px;">
            <i class="bi bi-magic me-1"></i>Áp dụng bộ size gợi ý
        </button>
    </div>
    <div class="card-body">
        <div id="draftSizeNotice" class="d-none"></div>

        {{-- Banner thông báo khi đổi sang danh mục khác có bộ size gợi ý phù hợp hơn --}}
        <div id="sizeCategoryMismatchBanner" class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3 small d-none">
            <span><i class="bi bi-lightbulb me-1"></i><span id="sizeCategoryMismatchText"></span></span>
            <div class="d-flex gap-2">
                <button type="button" id="sizeCategoryApplyBtn" class="btn btn-sm btn-warning fw-semibold">Áp dụng</button>
                <button type="button" id="sizeCategoryDismissBtn" class="btn btn-sm btn-outline-dark">Bỏ qua</button>
            </div>
        </div>

        <div id="draftSizesList" class="mb-3"></div>

        <div class="row g-2 align-items-end border-top pt-3">
            <div class="col-12 col-sm-5 position-relative">
                <label for="newSizeNameInput" class="form-label small text-muted mb-1">Thêm Size mới (tối đa 6 size)</label>
                <input type="text"
                       id="newSizeNameInput"
                       class="form-control"
                       autocomplete="off"
                       placeholder="VD: Size M, Nguyên cái..."
                       style="min-height: 44px;">
                <div id="sizeAutocompleteDropdown"
                     class="list-group shadow-lg position-absolute start-0 end-0 mt-1 d-none"
                     style="z-index: 1050; max-height: 240px; overflow-y: auto; border: 1px solid var(--coffee-border);">
                </div>
            </div>
            <div class="col-6 col-sm-4">
                <label for="newSizePriceInput" class="form-label small text-muted mb-1">Giá cộng thêm</label>
                <div class="input-group">
                    <input type="number" id="newSizePriceInput" class="form-control text-end" value="5000" min="0" step="1000" style="min-height: 44px;">
                    <span class="input-group-text">đ</span>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <button type="button" id="addSizeBtn" class="btn btn-outline-dark w-100 fw-semibold" style="min-height: 44px;">
                    <i class="bi bi-plus-lg me-1"></i>Thêm Size
                </button>
            </div>
        </div>

        {{-- Hàng chip gợi ý Size theo danh mục & tên món --}}
        <div class="mt-3 pt-2 border-top">
            <div class="small text-muted mb-2" id="sizeSuggestionMetaHint">
                Gợi ý Size phù hợp theo danh mục:
            </div>
            <div id="sizeSuggestionChipsContainer" class="d-flex flex-wrap gap-2"></div>
        </div>

        {{-- Công tắc & chip tùy chỉnh Mức đường / Mức đá thông minh theo danh mục --}}
        <div class="mt-3 pt-3 border-top">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="includeSugarIceCheckbox" name="include_sugar_ice" value="1" checked>
                <label class="form-check-label small fw-semibold" for="includeSugarIceCheckbox">
                    Tạo kèm tùy chọn Mức đường &amp; Mức đá
                </label>
            </div>
            <div id="sugarIceReasonText" class="small text-muted ms-1 mt-1">
                Đồ uống thường cho phép khách chọn Mức đường &amp; Mức đá.
            </div>

            <div id="sugarIceCustomizePanel" class="border rounded-3 p-3 mt-2 bg-body-tertiary">
                <div class="mb-3">
                    <div class="small fw-bold mb-2">Mức đường (bấm để bật/tắt, bấm <i class="bi bi-star"></i> để đặt mặc định):</div>
                    <div id="sugarLevelChipsContainer" class="d-flex flex-wrap gap-2 mb-2"></div>
                    <div class="input-group input-group-sm" style="max-width: 300px;">
                        <input type="text" id="newSugarLevelInput" class="form-control" placeholder="Thêm mức đường (VD: 30% đường)..." style="min-height: 38px;">
                        <button type="button" id="addSugarLevelBtn" class="btn btn-outline-dark">Thêm</button>
                    </div>
                </div>

                <div>
                    <div class="small fw-bold mb-2">Mức đá (tùy chọn riêng cho đá):</div>
                    <div id="iceLevelChipsContainer" class="d-flex flex-wrap gap-2 mb-2"></div>
                    <div class="input-group input-group-sm" style="max-width: 300px;">
                        <input type="text" id="newIceLevelInput" class="form-control" placeholder="Thêm mức đá (VD: Nhiều đá)..." style="min-height: 38px;">
                        <button type="button" id="addIceLevelBtn" class="btn btn-outline-dark">Thêm</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 2. Nhóm Topping (chế độ nháp, chỉnh sửa trực tiếp không cần lưu món trước) --}}
<div class="card mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold"><i class="bi bi-layers me-2"></i>Topping đi kèm (Nháp trên form)</span>
            <span class="badge bg-dark ms-2" id="draftToppingCount">0 topping</span>
        </div>
        <button type="button"
                id="openToppingSuggestionBtn"
                class="btn btn-coffee rounded-pill px-3"
                style="min-height: 44px;"
                aria-expanded="false">
            <i class="bi bi-plus-circle me-1"></i>Thêm topping
        </button>
    </div>

    <div class="card-body">
        <div id="draftToppingNotice" class="d-none"></div>

        {{-- Bảng gợi ý topping theo món & danh mục (mở ngay trong form, dùng mượt trên mobile/tablet) --}}
        <div id="toppingSuggestionPanel" class="border rounded-4 p-3 mb-4 bg-body-tertiary d-none" tabindex="-1">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="fw-bold"><i class="bi bi-stars text-warning me-1"></i>Gợi ý Topping phù hợp</div>
                    <div class="small text-muted" id="toppingSuggestionContextText">Ưu tiên topping hay đi kèm và bán chạy theo danh mục.</div>
                </div>
                <button type="button"
                        id="closeToppingSuggestionBtn"
                        class="btn btn-outline-secondary"
                        style="min-width: 44px; min-height: 44px;"
                        title="Đóng (Esc)">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="input-group mb-2">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text"
                       id="toppingSuggestionSearchInput"
                       class="form-control"
                       style="min-height: 44px;"
                       placeholder="Tìm nhanh topping (VD: trân châu, kem, pudding)...">
            </div>

            <div id="toppingSuggestionFallbackBanner" class="alert alert-info py-2 px-3 small mb-2 d-none"></div>

            <div id="toppingSuggestionListWrap" style="max-height: 300px; overflow-y: auto;"></div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top pt-3 mt-2">
                <button type="button"
                        id="batchAddToppingsBtn"
                        class="btn btn-primary fw-semibold"
                        style="min-height: 44px;"
                        disabled>
                    <i class="bi bi-check2-square me-1"></i>Thêm <span id="batchAddToppingsCount">0</span> topping đã chọn
                </button>
                <span class="small text-muted">Nhấn <kbd>Esc</kbd> để đóng &bull; <kbd>Enter</kbd> ở ô dưới để thêm nhanh</span>
            </div>

            {{-- Tạo topping mới ngay trong bảng gợi ý --}}
            <div class="border rounded-3 p-3 mt-3 bg-body">
                <div class="fw-semibold small text-uppercase text-muted mb-2">
                    <i class="bi bi-plus-square me-1"></i>Tạo topping mới không có trong gợi ý
                </div>
                <div id="customToppingError" class="alert alert-danger py-2 px-3 small mb-2 d-none"></div>
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-sm-5">
                        <input type="text"
                               id="customToppingNameInput"
                               class="form-control"
                               style="min-height: 44px;"
                               maxlength="100"
                               placeholder="Tên topping mới (VD: Trân châu khoai môn)">
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="input-group">
                            <input type="number"
                                   id="customToppingPriceInput"
                                   class="form-control text-end"
                                   style="min-height: 44px;"
                                   min="0"
                                   step="1000"
                                   value="5000">
                            <span class="input-group-text">đ</span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-2">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="customToppingDefaultInput">
                            <label class="form-check-label small" for="customToppingDefaultInput">Mặc định</label>
                        </div>
                    </div>
                    <div class="col-12 col-sm-2">
                        <button type="button"
                                id="createCustomToppingBtn"
                                class="btn btn-dark w-100 fw-semibold"
                                style="min-height: 44px;">
                            Thêm
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Danh sách Topping đang chỉnh sửa nháp --}}
        <div id="draftToppingsList"></div>
    </div>
</div>

