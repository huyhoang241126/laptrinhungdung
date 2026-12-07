@extends('admin.layouts.app')

@section('title', 'Thùng rác - Danh mục')

@section('content')
@include('admin.partials.trash_tabs')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Danh mục đã xóa mềm ({{ $categories->count() }})</span>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Về Danh mục
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th class="text-center">Số món (kể cả đã xóa)</th>
                    <th>Thời điểm xóa</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $cat)
                    <tr>
                        <td>{{ $cat->id }}</td>
                        <td class="fw-semibold">{{ $cat->name }}</td>
                        <td class="small text-muted">{{ $cat->description }}</td>
                        <td class="text-center">
                            <span class="badge {{ $cat->products_count > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-dark border' }}">{{ $cat->products_count }}</span>
                        </td>
                        <td class="small text-muted">{{ $cat->deleted_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.categories.restore', $cat->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success" style="min-height: 44px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Khôi phục
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.categories.force-destroy', $cat->id) }}" class="d-inline" onsubmit="return confirm('Xóa vĩnh viễn danh mục này? Thao tác không thể hoàn tác.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="min-height: 44px;">
                                    <i class="bi bi-x-octagon me-1"></i>Xóa vĩnh viễn
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">Thùng rác danh mục đang trống.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

