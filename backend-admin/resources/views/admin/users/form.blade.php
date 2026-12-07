@extends('admin.layouts.app')

@section('title', $user->exists ? 'Cập nhật Nhân viên' : 'Thêm Nhân viên mới')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.users.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách nhân viên
    </a>
</div>

<div class="card" style="max-width: 680px;">
    <div class="card-header">
        {{ $user->exists ? 'Chỉnh sửa thông tin Nhân sự' : 'Tạo tài khoản Nhân sự mới' }}
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user->id) : route('admin.users.store') }}">
            @csrf
            @if($user->exists)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Địa chỉ Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Mật khẩu {!! $user->exists ? '<small class="text-muted fw-normal">(Để trống nếu không đổi)</small>' : '<span class="text-danger">*</span>' !!}
                </label>
                <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vai trò</label>
                    <select name="role" class="form-select">
                        <option value="staff" @selected(old('role', $user->role ?? 'staff') === 'staff')>Nhân viên phục vụ (Staff)</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Quản trị viên (Admin)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="active" @selected(old('status', $user->status ?? 'active') === 'active')>Hoạt động (Active)</option>
                        <option value="locked" @selected(old('status', $user->status) === 'locked')>Khóa tài khoản (Locked)</option>
                    </select>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-coffee px-4">Lưu thông tin</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection

