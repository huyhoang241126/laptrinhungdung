<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <span><i class="bi bi-cup-hot me-2"></i>{{ $product->exists ? 'Thông tin Đồ uống / Bánh ngọt' : 'Thông tin Món mới' }}</span>
        @if(!$product->exists)
            <span class="badge bg-warning-subtle text-warning-emphasis d-none" id="unsavedChangesBadge">Chưa lưu</span>
        @endif
    </div>
    <div class="card-body">
        @if(!$product->exists)
            <div class="alert alert-danger d-none mb-3" id="createProductErrorBox" role="alert"></div>
        @endif

        <div class="mb-3 position-relative">
            <label for="dishNameInput" class="form-label fw-semibold">
                Tên món <span class="text-danger">*</span>
            </label>
            <input type="text"
                   id="dishNameInput"
                   name="name"
                   class="form-control"
                   autocomplete="off"
                   style="min-height: 44px;"
                   value="{{ old('name', $product->name) }}"
                   placeholder="Gõ tên món để xem gợi ý (VD: Trà sữa, Cà phê muối)..."
                   required>

            @if(!$product->exists)
                <div class="form-text">
                    Gợi ý tự động lấy từ menu mẫu, món đã tạo trước đó và món phổ biến theo ngành. Bạn vẫn có thể nhập tự do.
                </div>

                {{-- Dropdown Autocomplete Tên món --}}
                <div id="dishAutocompleteDropdown"
                     class="list-group shadow-lg position-absolute start-0 end-0 mt-1 d-none"
                     style="z-index: 1055; max-height: 320px; overflow-y: auto; border: 1px solid var(--coffee-border);">
                </div>

                <div id="dishAlreadyExistsNotice" class="alert alert-warning py-2 px-3 small mt-2 mb-0 d-none">
                    Món này đang có trong thực đơn hiện tại. Đã nạp sẵn cấu hình tham khảo; hãy chỉnh lại tên khác (ví dụ thêm "Đặc biệt") trước khi lưu nếu tạo biến thể mới.
                </div>
            @endif
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-7">
                <label for="dishCategorySelect" class="form-label fw-semibold">Danh mục <span class="text-danger">*</span></label>
                <select id="dishCategorySelect" name="category_id" class="form-select" style="min-height: 44px;" required>
                    <option value="">-- Chọn danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) old('category_id', $product->category_id) === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @if(!$product->exists)
                    <div id="dishCategorySuggestionHint" class="small text-warning-emphasis mt-1 d-none"></div>
                @endif
            </div>
            <div class="col-md-5">
                <label for="dishStatusSelect" class="form-label fw-semibold">Trạng thái bán</label>
                <select id="dishStatusSelect" name="status" class="form-select" style="min-height: 44px;">
                    <option value="available" @selected(old('status', $product->status) === 'available')>Đang bán (Available)</option>
                    <option value="out_of_stock" @selected(old('status', $product->status) === 'out_of_stock')>Hết hàng (Out of stock)</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label for="dishDescriptionInput" class="form-label fw-semibold">Mô tả ngắn</label>
            <textarea id="dishDescriptionInput"
                      name="description"
                      rows="2"
                      maxlength="500"
                      class="form-control"
                      placeholder="Hương vị nổi bật, thành phần chính...">{{ old('description', $product->description) }}</textarea>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="dishPriceInput" class="form-label fw-semibold">Giá gốc (VND) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="number"
                           id="dishPriceInput"
                           name="price"
                           class="form-control fw-bold"
                           style="min-height: 44px;"
                           min="0"
                           step="1000"
                           value="{{ old('price', $product->price ?? '') }}"
                           placeholder="39000"
                           required>
                    <span class="input-group-text">đ</span>
                </div>
                @if(!$product->exists)
                    <div id="dishPriceRangeHint" class="badge bg-info-subtle text-info-emphasis mt-2 d-none text-wrap text-start"></div>
                @endif
            </div>

            <div class="col-md-6">
                <label for="dishImageInput" class="form-label fw-semibold">Ảnh minh họa (tối đa 2MB, chặn SVG)</label>
                <input type="file"
                       id="dishImageInput"
                       name="image"
                       class="form-control"
                       style="min-height: 44px;"
                       accept="image/jpeg,image/png,image/webp">
                @php
                    $existingImageUrl = filled($product->image_path)
                        ? asset('storage/' . ltrim((string) $product->image_path, '/'))
                        : null;
                @endphp
                <div
                    id="dishImagePreviewWrap"
                    class="mt-2 {{ $existingImageUrl ? 'd-flex' : 'd-none' }} align-items-center gap-3"
                    data-initial-src="{{ $existingImageUrl ?? '' }}"
                >
                    <img
                        id="dishImagePreviewImg"
                        @if($existingImageUrl) src="{{ $existingImageUrl }}" @endif
                        alt="{{ $product->name ?: 'Xem trước ảnh món' }}"
                        class="rounded border flex-shrink-0 {{ $existingImageUrl ? '' : 'd-none' }}"
                        style="width: 72px; height: 72px; object-fit: cover;"
                    >
                    <div class="small text-muted min-w-0">
                        <div id="dishImagePreviewLabel" class="fw-semibold text-body">
                            {{ $existingImageUrl ? 'Ảnh hiện tại' : 'Xem trước ảnh mới' }}
                        </div>
                        @if($product->image_path)
                            <div id="dishImageCurrentPath" class="text-truncate">
                                Đường dẫn: <code>{{ $product->image_path }}</code>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if($product->exists)
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-coffee px-4" style="min-height: 44px;">Lưu thông tin món</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center" style="min-height: 44px;">Quay lại</a>
            </div>
        @endif
    </div>
</div>

