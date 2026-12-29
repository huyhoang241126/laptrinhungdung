@extends('admin.layouts.app')

@section('title', 'Quản trị Danh mục Thực đơn')

@section('content')
<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header">Thêm Danh mục mới</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.categories.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="newCategoryName" class="form-label fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" id="newCategoryName" name="name" class="form-control" autocomplete="off" placeholder="Ví dụ: Cà phê, Trà trái cây..." required>
                    </div>
                    <div class="mb-3">
                        <label for="newCategoryDescription" class="form-label fw-semibold">Mô tả</label>
                        <textarea id="newCategoryDescription" name="description" rows="3" class="form-control" autocomplete="off" placeholder="Mô tả ngắn gọn về nhóm đồ uống"></textarea>
                    </div>
                    <button type="submit" class="btn btn-coffee w-100">Thêm danh mục</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Danh sách Danh mục ({{ $categories->count() }})</span>
                <a href="{{ route('admin.categories.trash') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-trash3 me-1"></i>Thùng rác ({{ \App\Models\Category::onlyTrashed()->count() }})
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Tên danh mục & Mô tả</th>
                            <th class="text-center">Số món</th>
                            <th class="text-end">Cập nhật / Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $cat)
                            <tr>
                                <td>{{ $cat->id }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.categories.update', $cat->id) }}" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-5">
                                            <input type="text" name="name" class="form-control form-control-sm fw-semibold" aria-label="Tên danh mục" autocomplete="off" value="{{ $cat->name }}" required>
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" name="description" class="form-control form-control-sm" aria-label="Mô tả danh mục" autocomplete="off" value="{{ $cat->description }}" placeholder="Mô tả...">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100 text-nowrap">Lưu</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary-subtle text-secondary">{{ $cat->products_count }} món</span>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.categories.destroy', $cat->id) }}" onsubmit="return confirm('Chuyển danh mục này vào thùng rác? Các món thuộc danh mục sẽ tạm ẩn khỏi thực đơn khách hàng.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Chưa có danh mục nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

