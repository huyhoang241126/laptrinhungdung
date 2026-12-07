@extends('admin.layouts.app')

@section('title', 'Quản lý Bàn ăn, Mã QR Đặt món & Đặt bàn')

@section('content')
@php
    $isAdmin = auth()->user()?->isAdmin();
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Sơ đồ Bàn & Mã QR Đặt món tại Bàn</h1>
        <p class="text-muted small mb-0">
            Mỗi bàn có một mã <code>COFFEE_QR|{qr_token}</code> riêng. Có thể làm mới mã QR bất kỳ lúc nào để chống spam đơn ảo.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.tables.qr-print-all') }}" target="_blank" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-printer-fill me-1"></i>In tất cả 10 thẻ QR để bàn
        </a>
    </div>
</div>

<!-- Lưới 10 bàn kèm Mã QR trực tiếp -->
<div class="row g-3 mb-4">
    @foreach($tables as $t)
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
            <div class="card h-100 {{ $t->status === 'occupied' ? 'border-danger' : 'border-success' }}">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-bold fs-6">BÀN SỐ {{ $t->table_number }}</span>
                    @if($t->status === 'occupied')
                        <span class="badge bg-danger">Có khách ({{ $t->capacity }} ghế)</span>
                    @else
                        <span class="badge bg-success">Bàn trống ({{ $t->capacity }} ghế)</span>
                    @endif
                </div>
                <div class="card-body text-center d-flex flex-column align-items-center justify-content-between">
                    <div class="p-2 bg-white border rounded-3 mb-2 qr-box" data-qr-payload="COFFEE_QR|{{ $t->qr_token }}"></div>
                    <code class="small text-muted d-block mb-3 text-truncate" style="max-width: 100%;" title="COFFEE_QR|{{ $t->qr_token }}">
                        COFFEE_QR|{{ $t->qr_token }}
                    </code>

                    <div class="d-flex flex-wrap gap-1 justify-content-center w-100">
                        <a href="{{ route('admin.tables.qr-print', $t->id) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-printer"></i> In thẻ QR
                        </a>

                        <form method="POST" action="{{ route('admin.tables.regenerate-qr', $t->id) }}" onsubmit="return confirm('Làm mới mã QR cho Bàn số {{ $t->table_number }}? Mã QR in cũ sẽ bị vô hiệu hóa ngay.')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark" title="Sinh token QR mới chống spam">
                                <i class="bi bi-shield-lock"></i> Làm mới QR
                            </button>
                        </form>

                        @if($t->status === 'occupied')
                            <form method="POST" action="{{ route('admin.tables.release', $t->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="bi bi-check2"></i> Trả bàn trống
                                </button>
                            </form>
                        @endif

                        @if($isAdmin && $t->status === 'empty')
                            <form method="POST" action="{{ route('admin.tables.destroy', $t->id) }}" onsubmit="return confirm('Xóa Bàn số {{ $t->table_number }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    @if($isAdmin)
        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header">Thêm Bàn ăn mới (Chỉ Admin)</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.tables.store') }}" class="row g-2">
                        @csrf
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Số bàn</label>
                            <input type="number" name="table_number" class="form-control" min="1" placeholder="11" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Sức chứa</label>
                            <input type="number" name="capacity" class="form-control" min="1" value="4" required>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-coffee w-100">Thêm bàn & Tự sinh QR</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="col-12 {{ $isAdmin ? 'col-lg-8' : 'col-lg-12' }}">
        <div class="card">
            <div class="card-header">Quản lý Đặt bàn trước (Reservations)</div>
            <div class="card-body border-bottom">
                <form method="POST" action="{{ route('admin.tables.reservations.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-3">
                        <input type="text" name="customer_name" class="form-control form-control-sm" placeholder="Tên khách đặt" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="customer_phone" class="form-control form-control-sm" placeholder="Số điện thoại" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="guest_count" class="form-control form-control-sm" min="1" value="2" required>
                    </div>
                    <div class="col-md-2">
                        <select name="table_id" class="form-select form-select-sm" required>
                            @foreach($tables as $t)
                                <option value="{{ $t->id }}">Bàn {{ $t->table_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="datetime-local" name="reservation_time" class="form-control form-control-sm" value="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-dark">Lưu lịch đặt bàn</button>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Khách đặt</th>
                            <th>Bàn</th>
                            <th>Thời gian</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Xử lý</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reservations as $r)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $r->customer_name }}</div>
                                    <small class="text-muted">{{ $r->customer_phone }} ({{ $r->guest_count }} khách)</small>
                                </td>
                                <td>Bàn {{ $r->table?->table_number }}</td>
                                <td>{{ $r->reservation_time?->format('H:i d/m/Y') }}</td>
                                <td>
                                    @if($r->status === 'confirmed')
                                        <span class="badge bg-primary-subtle text-primary">Đã xác nhận</span>
                                    @elseif($r->status === 'completed')
                                        <span class="badge bg-success-subtle text-success">Đã nhận bàn</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Đã hủy</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($r->status === 'confirmed')
                                        <form method="POST" action="{{ route('admin.tables.reservations.status', $r->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-sm btn-success">Nhận bàn</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.tables.reservations.status', $r->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hủy</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-3 text-muted">Chưa có lịch đặt bàn nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof QRCode === 'undefined') return;
        document.querySelectorAll('.qr-box').forEach(function (el) {
            const payload = el.getAttribute('data-qr-payload');
            if (!payload) return;
            new QRCode(el, {
                text: payload,
                width: 132,
                height: 132,
                colorDark: '#2C1E16',
                colorLight: '#FFFFFF',
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    });
</script>
@endsection
