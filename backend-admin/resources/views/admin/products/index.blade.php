@extends('admin.layouts.app')

@section('title', 'Quản trị Thực đơn Đồ uống')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Quản trị Thực đơn</h1>
        <p class="text-muted small mb-0">Quản lý danh sách đồ uống, bánh ngọt, tải ảnh an toàn (chặn SVG) và gạt nhanh trạng thái Còn hàng / Hết hàng 1 chạm.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('public.menu') }}" target="_blank" rel="noopener" class="btn btn-outline-dark rounded-pill px-3">
            <i class="bi bi-printer me-1"></i>Xem / In Menu
        </a>
        <a href="{{ route('admin.products.trash') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i>Thùng rác ({{ \App\Models\Product::onlyTrashed()->count() }})
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i>Thêm món mới
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Tìm kiếm tên món...">
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">-- Tất cả danh mục --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) request('category_id') === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="available" @selected(request('status') === 'available')>Còn hàng (Available)</option>
                    <option value="out_of_stock" @selected(request('status') === 'out_of_stock')>Hết hàng (Out of stock)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark w-100">Lọc</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Xóa</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Ảnh</th>
                    <th>Tên món</th>
                    <th>Danh mục</th>
                    <th class="text-end">Giá bán</th>
                    <th>Trạng thái (Gạt nhanh 1 chạm)</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td>
                            @if($p->image_path)
                                <img src="{{ asset('storage/' . $p->image_path) }}" alt="{{ $p->name }}" class="rounded" style="width: 46px; height: 46px; object-fit: cover;">
                            @else
                                <span class="d-inline-flex align-items-center justify-content-center rounded bg-light text-muted border" style="width: 46px; height: 46px;">
                                    <i class="bi bi-cup-hot"></i>
                                </span>
                            @endif
                        </td>
                        <td class="fw-semibold">
                            <div>{{ $p->name }}</div>
                            @if($p->description)
                                <div class="text-muted fw-normal small mt-1">{{ \Illuminate\Support\Str::limit($p->description, 75) }}</div>
                            @endif
                            @if(($p->option_groups_count ?? 0) > 0)
                                <span class="badge bg-secondary-subtle text-dark fw-normal mt-1">{{ $p->option_groups_count }} nhóm tùy chọn</span>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $p->category?->name }}</span></td>
                        <td class="text-end fw-bold">{{ number_format($p->price, 0, ',', '.') }} đ</td>
                        <td>
                            <form method="POST" action="{{ route('admin.products.toggle-status', $p->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm rounded-pill {{ $p->status === 'available' ? 'btn-success' : 'btn-danger' }}">
                                    <i class="bi {{ $p->status === 'available' ? 'bi-check-circle' : 'bi-slash-circle' }} me-1"></i>
                                    {{ $p->status === 'available' ? 'Còn hàng' : 'Hết hàng' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.products.edit', $p->id) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $p->id) }}" class="d-inline" onsubmit="return confirm('Chuyển món này vào thùng rác? Có thể khôi phục lại sau.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có món nào trong thực đơn.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="card-footer">{{ $products->links() }}</div>
    @endif
</div>
@endsection
