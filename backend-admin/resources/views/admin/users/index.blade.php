@extends('admin.layouts.app')

@section('title', 'Quản trị Nhân viên')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Quản trị Nhân viên</h1>
        <p class="text-muted small mb-0">Khi khóa tài khoản nhân viên, hệ thống tự động thu hồi toàn bộ Sanctum Token đang đăng nhập trên Mobile.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-coffee rounded-pill px-3">
        <i class="bi bi-plus-lg me-1"></i>Thêm nhân viên
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Tìm theo họ tên hoặc email...">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">-- Tất cả vai trò --</option>
                    <option value="staff" @selected(request('role') === 'staff')>Nhân viên phục vụ (Staff)</option>
                    <option value="admin" @selected(request('role') === 'admin')>Quản trị viên (Admin)</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">-- Trạng thái --</option>
                    <option value="active" @selected(request('status') === 'active')>Hoạt động</option>
                    <option value="locked" @selected(request('status') === 'locked')>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark w-100">Lọc</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Xóa</a>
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
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td>{{ $u->id }}</td>
                        <td class="fw-semibold">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>
                            @if($u->role === 'admin')
                                <span class="badge bg-dark">Quản trị viên</span>
                            @else
                                <span class="badge bg-info-subtle text-info-emphasis border border-info">Nhân viên (Staff)</span>
                            @endif
                        </td>
                        <td>
                            @if($u->status === 'active')
                                <span class="badge bg-success-subtle text-success border border-success">Đang hoạt động</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger">Đã khóa</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.users.edit', $u->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Sửa
                                </a>
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-lock', $u->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $u->status === 'locked' ? 'btn-outline-success' : 'btn-outline-warning' }}">
                                            <i class="bi {{ $u->status === 'locked' ? 'bi-unlock' : 'bi-lock' }}"></i>
                                            {{ $u->status === 'locked' ? 'Mở khóa' : 'Khóa' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" class="d-inline" onsubmit="return confirm('Xác nhận xóa tài khoản này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Không có tài khoản nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="card-footer">{{ $users->links() }}</div>
    @endif
</div>
@endsection

