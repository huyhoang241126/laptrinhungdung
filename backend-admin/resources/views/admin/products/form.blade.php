@extends('admin.layouts.app')

@section('title', $product->exists ? 'Chỉnh sửa Đồ uống & Tùy chọn' : 'Tạo món mới & Cấu hình Topping')

@section('styles')
<style>
    .dish-suggestion-item.active,
    .size-ac-item.active {
        background-color: var(--coffee-primary);
        border-color: var(--coffee-primary);
        color: #fff;
    }
    .draft-option-row {
        transition: box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .draft-option-row:hover {
        box-shadow: 0 3px 10px rgba(44, 30, 22, 0.08);
    }
    .drag-handle {
        cursor: grab;
    }
    .mobile-sticky-save-bar {
        position: sticky;
        bottom: 0;
        z-index: 1020;
        background-color: var(--coffee-card);
        border-top: 1px solid var(--coffee-border);
    }
</style>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('admin.products.index') }}" class="text-decoration-none text-muted small d-inline-flex align-items-center" style="min-height: 44px;">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách thực đơn
    </a>
</div>

@if(!$product->exists)
    <form id="createProductForm" method="POST" enctype="multipart/form-data" action="{{ route('admin.products.store') }}" novalidate>
        @csrf
        <div class="row g-4">
            <div class="col-12 col-xl-5">
                @include('admin.products.partials._dish_form_fields')
            </div>

            <div class="col-12 col-xl-7">
                @include('admin.products.partials._topping_draft_panel')
            </div>
        </div>

        <div class="mobile-sticky-save-bar rounded-4 shadow-sm p-3 mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted d-none d-md-block">
                <i class="bi bi-shield-check me-1 text-success"></i>Lưu món cùng toàn bộ Size &amp; Topping trong một giao dịch an toàn (tự động hoàn tác nếu có lỗi).
            </div>
            <div class="d-flex gap-2 w-100 w-md-auto justify-content-end" style="flex: 0 1 auto;">
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center px-3 btn-cancel-create" style="min-height: 48px;">
                    Hủy
                </a>
                <button type="submit" id="saveProductSubmitBtn" class="btn btn-coffee px-4 fw-bold d-inline-flex align-items-center justify-content-center flex-grow-1 flex-md-grow-0" style="min-height: 48px;">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="saveProductSpinner" role="status" aria-hidden="true"></span>
                    <i class="bi bi-check2-circle me-1"></i>Lưu món
                </button>
            </div>
        </div>
    </form>
@else
<div class="row g-4">
    <div class="col-12 col-xl-5">
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.products.update', $product->id) }}">
            @csrf
            @method('PUT')
            @include('admin.products.partials._dish_form_fields')
        </form>
    </div>

    <div class="col-12 col-xl-7">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-sliders me-2"></i>Thêm Nhóm Tùy chọn mới cho "{{ $product->name }}"</span>
                    <span class="badge bg-dark">{{ $product->optionGroups->count() }} nhóm</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.products.option-groups.store', $product->id) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-4">
                            <label for="newGroupName" class="form-label small fw-semibold mb-1">Tên nhóm <span class="text-danger">*</span></label>
                            <input type="text" id="newGroupName" name="name" class="form-control form-control-sm" placeholder="VD: Chọn Size, Topping thêm" required>
                        </div>
                        <div class="col-md-3">
                            <label for="newGroupType" class="form-label small fw-semibold mb-1">Kiểu chọn</label>
                            <select id="newGroupType" name="type" class="form-select form-select-sm">
                                <option value="single">Chọn 1 (Radio)</option>
                                <option value="multiple">Chọn nhiều (Checkbox)</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label for="newGroupMin" class="form-label small fw-semibold mb-1">Min</label>
                            <input type="number" id="newGroupMin" name="min_select" class="form-control form-control-sm" value="0" min="0" max="20" required>
                        </div>
                        <div class="col-md-1">
                            <label for="newGroupMax" class="form-label small fw-semibold mb-1">Max</label>
                            <input type="number" id="newGroupMax" name="max_select" class="form-control form-control-sm" value="1" min="1" max="20" required>
                        </div>
                        <div class="col-md-3 d-flex align-items-center justify-content-between gap-2">
                            <div class="form-check mb-0">
                                <input type="hidden" name="is_required" value="0">
                                <input class="form-check-input" type="checkbox" name="is_required" value="1" id="newGroupRequired">
                                <label class="form-check-label small fw-semibold" for="newGroupRequired">Bắt buộc</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-coffee px-3">
                                <i class="bi bi-plus-lg me-1"></i>Thêm nhóm
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @forelse($product->optionGroups as $group)
                <div class="card mb-3 {{ !$group->is_active ? 'opacity-75 border-secondary' : '' }}">
                    <div class="card-header bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <span class="fw-bold">{{ $group->name }}</span>
                                <span class="badge {{ $group->type === 'single' ? 'bg-primary-subtle text-primary-emphasis' : 'bg-info-subtle text-info-emphasis' }} ms-1">
                                    {{ $group->type === 'single' ? 'Chọn 1' : 'Chọn nhiều' }}
                                </span>
                                @if($group->is_required)
                                    <span class="badge bg-danger-subtle text-danger-emphasis">Bắt buộc</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Không bắt buộc</span>
                                @endif
                                <span class="text-muted small ms-1">(Min: {{ $group->min_select }} / Max: {{ $group->max_select }})</span>
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                <form method="POST" action="{{ route('admin.products.option-groups.toggle', [$product->id, $group->id]) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $group->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                        {{ $group->is_active ? 'Đang bật' : 'Đang tắt' }}
                                    </button>
                                </form>

                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#editGroup{{ $group->id }}">
                                    Sửa nhóm
                                </button>

                                <form method="POST" action="{{ route('admin.products.option-groups.destroy', [$product->id, $group->id]) }}" class="d-inline" onsubmit="return confirm('Xóa nhóm tùy chọn {{ $group->name }} và các lựa chọn bên trong?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>

                        <div class="collapse mt-3" id="editGroup{{ $group->id }}">
                            <form method="POST" action="{{ route('admin.products.option-groups.update', [$product->id, $group->id]) }}" class="row g-2 align-items-end bg-body-tertiary p-2 rounded border">
                                @csrf
                                @method('PUT')
                                <div class="col-md-4">
                                    <label for="editGroupName{{ $group->id }}" class="form-label small mb-1">Tên nhóm</label>
                                    <input type="text" id="editGroupName{{ $group->id }}" name="name" class="form-control form-control-sm" value="{{ $group->name }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="editGroupType{{ $group->id }}" class="form-label small mb-1">Kiểu chọn</label>
                                    <select id="editGroupType{{ $group->id }}" name="type" class="form-select form-select-sm">
                                        <option value="single" @selected($group->type === 'single')>Chọn 1 (Radio)</option>
                                        <option value="multiple" @selected($group->type === 'multiple')>Chọn nhiều (Checkbox)</option>
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <label for="editGroupMin{{ $group->id }}" class="form-label small mb-1">Min</label>
                                    <input type="number" id="editGroupMin{{ $group->id }}" name="min_select" class="form-control form-control-sm" value="{{ $group->min_select }}" min="0" max="20" required>
                                </div>
                                <div class="col-md-1">
                                    <label for="editGroupMax{{ $group->id }}" class="form-label small mb-1">Max</label>
                                    <input type="number" id="editGroupMax{{ $group->id }}" name="max_select" class="form-control form-control-sm" value="{{ $group->max_select }}" min="1" max="20" required>
                                </div>
                                <div class="col-md-3 d-flex align-items-center justify-content-between">
                                    <div class="form-check mb-0">
                                        <input type="hidden" name="is_required" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_required" value="1" id="reqGroup{{ $group->id }}" @checked($group->is_required)>
                                        <label class="form-check-label small" for="reqGroup{{ $group->id }}">Bắt buộc</label>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary">Lưu</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tên lựa chọn</th>
                                        <th class="text-end">Giá cộng thêm</th>
                                        <th class="text-center">Mặc định</th>
                                        <th class="text-center">Trạng thái</th>
                                        <th class="text-end">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($group->options as $opt)
                                        <tr>
                                            <td class="fw-semibold">{{ $opt->name }}</td>
                                            <td class="text-end {{ $opt->extra_price > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                                +{{ number_format($opt->extra_price, 0, ',', '.') }} đ
                                            </td>
                                            <td class="text-center">
                                                @if($opt->is_default)
                                                    <span class="badge bg-warning text-dark">Mặc định</span>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <form method="POST" action="{{ route('admin.products.options.toggle', [$product->id, $opt->id]) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm py-0 px-2 {{ $opt->is_active ? 'btn-success' : 'btn-secondary' }}">
                                                        {{ $opt->is_active ? 'Đang bật' : 'Tạm tắt' }}
                                                    </button>
                                                </form>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="collapse" data-bs-target="#editOpt{{ $opt->id }}">
                                                    Sửa
                                                </button>
                                                <form method="POST" action="{{ route('admin.products.options.destroy', [$product->id, $opt->id]) }}" class="d-inline" onsubmit="return confirm('Xóa lựa chọn {{ $opt->name }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-x-lg"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="editOpt{{ $opt->id }}">
                                            <td colspan="5" class="bg-light">
                                                <form method="POST" action="{{ route('admin.products.options.update', [$product->id, $opt->id]) }}" class="row g-2 align-items-center p-1">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="col-md-5">
                                                        <input type="text" name="name" class="form-control form-control-sm" aria-label="Tên lựa chọn" value="{{ $opt->name }}" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <input type="number" name="extra_price" class="form-control form-control-sm" aria-label="Giá cộng thêm (VND)" value="{{ $opt->extra_price }}" min="0" step="1000" required>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <div class="form-check mb-0">
                                                            <input type="hidden" name="is_default" value="0">
                                                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="defOpt{{ $opt->id }}" @checked($opt->is_default)>
                                                            <label class="form-check-label small" for="defOpt{{ $opt->id }}">Mặc định</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-2 text-end">
                                                        <button type="submit" class="btn btn-sm btn-primary w-100">Lưu</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted small py-2">Chưa có lựa chọn nào trong nhóm này.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('admin.products.options.store', [$product->id, $group->id]) }}" class="row g-2 align-items-center border-top pt-2">
                            @csrf
                            <div class="col-md-5">
                                <input type="text" name="name" class="form-control form-control-sm" aria-label="Tên lựa chọn mới cho nhóm {{ $group->name }}" placeholder="Tên lựa chọn mới (VD: Size L, Trân châu đen)" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="extra_price" class="form-control form-control-sm" aria-label="Giá thêm cho lựa chọn mới (VND)" value="0" min="0" step="1000" placeholder="Giá thêm (VND)" required>
                            </div>
                            <div class="col-md-2">
                                <div class="form-check mb-0">
                                    <input type="hidden" name="is_default" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="newDefOpt{{ $group->id }}">
                                    <label class="form-check-label small" for="newDefOpt{{ $group->id }}">Mặc định</label>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-outline-dark w-100">
                                    <i class="bi bi-plus"></i> Thêm
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="card">
                    <div class="card-body text-center text-muted py-4">
                        Món này hiện chưa có nhóm tùy chọn nào (ví dụ: Bánh ngọt phục vụ nguyên bản).
                    </div>
                </div>
            @endforelse
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
    (function () {
        const input = document.getElementById('dishImageInput');
        const wrap = document.getElementById('dishImagePreviewWrap');
        const img = document.getElementById('dishImagePreviewImg');
        const label = document.getElementById('dishImagePreviewLabel');
        if (!input || !wrap || !img) return;

        const initialSrc = (wrap.getAttribute('data-initial-src') || '').trim();
        let activeObjectUrl = null;

        function revokeActiveUrl() {
            if (activeObjectUrl) {
                URL.revokeObjectURL(activeObjectUrl);
                activeObjectUrl = null;
            }
        }

        function hidePreview() {
            img.removeAttribute('src');
            img.classList.add('d-none');
            wrap.classList.remove('d-flex');
            wrap.classList.add('d-none');
        }

        function showPreview(src, text) {
            img.setAttribute('src', src);
            img.classList.remove('d-none');
            wrap.classList.remove('d-none');
            wrap.classList.add('d-flex');
            if (label && text) {
                label.textContent = text;
            }
        }

        img.addEventListener('error', function () {
            hidePreview();
        });

        input.addEventListener('change', function () {
            revokeActiveUrl();
            const file = input.files && input.files[0];
            if (file) {
                activeObjectUrl = URL.createObjectURL(file);
                showPreview(activeObjectUrl, 'Xem trước ảnh mới');
            } else if (initialSrc) {
                showPreview(initialSrc, 'Ảnh hiện tại');
            } else {
                hidePreview();
            }
        });

        window.addEventListener('beforeunload', revokeActiveUrl);
    })();
</script>
@if(!$product->exists)
    <script src="{{ asset('js/menu-builder/suggestion-service.js') }}"></script>
    <script src="{{ asset('js/menu-builder/size-option-draft-manager.js') }}"></script>
    <script src="{{ asset('js/menu-builder/topping-draft-manager.js') }}"></script>
    <script src="{{ asset('js/menu-builder/dish-form-controller.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let initialToppings = [];
            let initialSizes = [];
            try {
                initialToppings = JSON.parse(document.getElementById('draftToppingsInput')?.value || '[]');
                initialSizes = JSON.parse(document.getElementById('draftSizesInput')?.value || '[]');
            } catch (e) {
                initialToppings = [];
                initialSizes = [];
            }

            new window.MenuBuilder.DishFormController({
                formId: 'createProductForm',
                dishesEndpoint: @json(route('admin.suggestions.dishes')),
                toppingsEndpoint: @json(route('admin.suggestions.toppings')),
                sizesEndpoint: @json(route('admin.suggestions.sizes')),
                optionsEndpoint: @json(route('admin.suggestions.options')),
                initialToppings: Array.isArray(initialToppings) ? initialToppings : [],
                initialSizes: Array.isArray(initialSizes) ? initialSizes : [],
            });
        });
    </script>
@endif
@endsection
