@extends('admin.layouts.app')

@section('title', 'Nhật ký Hệ thống (Audit Log)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Nhật ký Thao tác Quản trị (Audit Log)</h1>
        <p class="text-muted small mb-0">
            Ghi nhận bất biến các thao tác nhạy cảm (đổi giá món, voucher, chỉnh điểm, hoàn tiền, khóa/mở khóa, cấp MK tạm, cấu hình VietQR, xuất báo cáo). Không có chức năng chỉnh sửa hoặc xóa log.
        </p>
    </div>
    <span class="badge bg-dark-subtle text-dark-emphasis border px-3 py-2 rounded-pill">
        <i class="bi bi-shield-lock me-1"></i>Chỉ Admin &bull; Chỉ đọc
    </span>
</div>

<!-- Bộ lọc Nhật ký -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-2">
                <label for="auditFrom" class="form-label small fw-semibold mb-1">Từ ngày</label>
                <input type="date" id="auditFrom" name="from" class="form-control" value="{{ $filters['from'] }}">
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="auditTo" class="form-label small fw-semibold mb-1">Đến ngày</label>
                <input type="date" id="auditTo" name="to" class="form-control" value="{{ $filters['to'] }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="auditAction" class="form-label small fw-semibold mb-1">Hành động</label>
                <select id="auditAction" name="action" class="form-select">
                    <option value="">-- Tất cả hành động --</option>
                    @foreach($actionLabels as $actionKey => $meta)
                        <option value="{{ $actionKey }}" {{ $filters['action'] === $actionKey ? 'selected' : '' }}>
                            {{ $meta['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="auditActor" class="form-label small fw-semibold mb-1">Người thực hiện</label>
                <select id="auditActor" name="actor_user_id" class="form-select">
                    <option value="">-- Tất cả nhân sự --</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" {{ $filters['actor_user_id'] === $actor->id ? 'selected' : '' }}>
                            {{ $actor->name }} ({{ $actor->role }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-coffee flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Lọc
                </button>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Xóa</a>
            </div>
        </form>
    </div>
</div>

<!-- Bảng Audit Log -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-journal-text me-2"></i>Danh sách Nhật ký</span>
        <span class="badge bg-secondary-subtle text-secondary">{{ number_format($logs->total(), 0, ',', '.') }} bản ghi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-top mb-0">
            <thead>
                <tr>
                    <th style="min-width: 145px;">Thời gian</th>
                    <th style="min-width: 165px;">Người thực hiện</th>
                    <th style="min-width: 175px;">Hành động &amp; Đối tượng</th>
                    <th style="min-width: 340px;">Giá trị Cũ / Mới</th>
                    <th style="min-width: 200px;">Ghi chú &amp; IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $oldValues = is_array($log->old_values) ? $log->old_values : [];
                        $newValues = is_array($log->new_values) ? $log->new_values : [];
                        $allKeys = array_values(array_unique(array_merge(array_keys($oldValues), array_keys($newValues))));
                    @endphp
                    <tr>
                        <td class="small text-nowrap">
                            <div class="fw-semibold">{{ $log->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}</div>
                            <span class="text-muted">#{{ $log->id }}</span>
                        </td>
                        <td class="small">
                            @if($log->actor)
                                <div class="fw-semibold">{{ $log->actor->name }}</div>
                                <div class="text-muted">{{ $log->actor->email }} ({{ $log->actor->role }})</div>
                            @elseif($log->actor_name)
                                <div class="fw-semibold">{{ $log->actor_name }}</div>
                                <div class="text-muted fst-italic">(Tài khoản đã xóa)</div>
                            @else
                                <span class="text-muted fst-italic">Hệ thống</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $log->actionBadgeClass() }} mb-1">{{ $log->actionLabel() }}</span>
                            <div class="small text-muted">
                                <code>{{ $log->target_type }}@if($log->target_id !== null)#{{ $log->target_id }}@endif</code>
                            </div>
                        </td>
                        <td class="small">
                            @if(count($allKeys) > 0)
                                <div class="d-flex flex-column gap-1">
                                    @foreach($allKeys as $fieldKey)
                                        @php
                                            $hasOld = array_key_exists($fieldKey, $oldValues);
                                            $hasNew = array_key_exists($fieldKey, $newValues);
                                            $oldFormatted = $hasOld ? \App\Models\AuditLog::formatValue($fieldKey, $oldValues[$fieldKey]) : null;
                                            $newFormatted = $hasNew ? \App\Models\AuditLog::formatValue($fieldKey, $newValues[$fieldKey]) : null;
                                        @endphp
                                        <div class="border-bottom pb-1">
                                            <span class="fw-semibold text-secondary">{{ \App\Models\AuditLog::fieldLabel($fieldKey) }}:</span>
                                            @if($hasOld && $hasNew && $oldValues[$fieldKey] !== $newValues[$fieldKey])
                                                <span class="text-danger text-decoration-line-through me-1">{{ $oldFormatted }}</span>
                                                <i class="bi bi-arrow-right small text-muted me-1"></i>
                                                <span class="text-success fw-semibold">{{ $newFormatted }}</span>
                                            @elseif($hasNew)
                                                <span class="text-success fw-semibold">{{ $newFormatted }}</span>
                                            @elseif($hasOld)
                                                <span class="text-danger">{{ $oldFormatted }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted fst-italic">Không có dữ liệu chi tiết</span>
                            @endif
                        </td>
                        <td class="small">
                            <div>{{ $log->note ?: '-' }}</div>
                            @if($log->ip_address)
                                <div class="text-muted mt-1"><i class="bi bi-geo-alt me-1"></i><code>{{ $log->ip_address }}</code></div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Chưa có bản ghi nhật ký nào phù hợp với bộ lọc.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
