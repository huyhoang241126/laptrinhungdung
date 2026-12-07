@extends('admin.layouts.app')

@section('title', 'Thùng rác - Đồ uống')

@section('content')
@include('admin.partials.trash_tabs')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Đồ uống đã xóa mềm ({{ $products->total() }})</span>
        <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Về Thực đơn
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Tên món</th>
                    <th>Danh mục</th>
                    <th class="text-end">Giá bán</th>
                    <th class="text-center">Dòng hóa đơn</th>
                    <th>Thời điểm xóa</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td class="fw-semibold">{{ $p->name }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $p->category?->name ?? 'Không rõ' }}</span>
                            @if($p->category && $p->category->trashed())
                                <span class="badge bg-danger-subtle text-danger ms-1">Danh mục trong thùng rác</span>
                            @endif
                        </td>
                        <td class="text-end">{{ number_format($p->price, 0, ',', '.') }} đ</td>
                        <td class="text-center">
                            <span class="badge {{ $p->order_items_count > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-dark border' }}">{{ $p->order_items_count }}</span>
                        </td>
                        <td class="small text-muted">{{ $p->deleted_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.products.restore', $p->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-success" style="min-height: 44px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Khôi phục
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.force-destroy', $p->id) }}" class="d-inline" onsubmit="return confirm('Xóa vĩnh viễn món này? Thao tác không thể hoàn tác.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="min-height: 44px;">
                                    <i class="bi bi-x-octagon me-1"></i>Xóa vĩnh viễn
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">Thùng rác đồ uống đang trống.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="card-footer">{{ $products->links() }}</div>
    @endif
</div>
@endsection

