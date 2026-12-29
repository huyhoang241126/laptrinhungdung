@extends('admin.layouts.app')

@section('title', 'Chi tiết Hóa đơn ' . $order->order_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('admin.orders.index') }}" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách đơn hàng
    </a>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.orders.labels', $order->id) }}" target="_blank" class="btn btn-outline-primary rounded-pill px-3">
            <i class="bi bi-tag me-1"></i>In Tem Dán Ly (50x30mm)
        </a>
        <a href="{{ route('admin.orders.print', $order->id) }}" target="_blank" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-printer me-1"></i>In hóa đơn nhiệt (80mm)
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    Danh sách Món đã gọi ({{ $order->order_code }})
                    @if($order->queue_number)
                        <span class="badge bg-warning text-dark ms-1">STT #{{ str_pad((string) $order->queue_number, 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                </span>
                <span>
                    @if(($order->order_type ?? 'dine_in') === 'takeaway')
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Mang đi (Takeaway)</span>
                    @elseif($order->table?->table_number)
                        Bàn số {{ $order->table->table_number }}
                    @else
                        —
                    @endif
                </span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tên món & Tùy chọn</th>
                            <th>Ghi chú</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->product?->name }}</div>
                                    @if($item->options && $item->options->isNotEmpty())
                                        <div class="small text-secondary mt-1">
                                            @foreach($item->options as $opt)
                                                <div>&bull; {{ $opt->group_name ? $opt->group_name.': ' : '' }}<strong>{{ $opt->option_name }}</strong>{{ $opt->extra_price > 0 ? ' (+'.number_format($opt->extra_price, 0, ',', '.').' đ)' : '' }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $item->note ?? '-' }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">{{ number_format($item->price, 0, ',', '.') }} đ</td>
                                <td class="text-end fw-bold">{{ number_format($item->amount, 0, ',', '.') }} đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Thông tin Thanh toán</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Nhân viên / Pha chế:</span>
                    <span class="fw-semibold">{{ $order->barista?->name ?? $order->user?->name ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Khách thành viên:</span>
                    <span class="fw-semibold">{{ $order->customer?->name ?? 'Khách lẻ' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Thời gian đặt:</span>
                    <span>{{ $order->order_date?->format('H:i d/m/Y') }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Trạng thái thanh toán:</span>
                    <span class="fw-bold text-uppercase">{{ $order->payment_status }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Tổng tiền món:</span>
                    <span class="fw-semibold">{{ number_format($order->total_amount, 0, ',', '.') }} đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2 text-danger">
                    <span>Giảm giá:</span>
                    <span>-{{ number_format($order->discount_amount, 0, ',', '.') }} đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2 fs-5 fw-bold text-success">
                    <span>Thành tiền:</span>
                    <span>{{ number_format($order->final_amount, 0, ',', '.') }} đ</span>
                </div>
                <div class="d-flex justify-content-between small text-muted">
                    <span>Điểm tích lũy cộng thêm:</span>
                    <span>+{{ $order->points_earned }} điểm</span>
                </div>

                @if($order->payment)
                    <hr>
                    <div class="small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Phương thức:</span>
                            <span class="fw-semibold text-uppercase">{{ $order->payment->payment_method }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Tiền khách đưa:</span>
                            <span>{{ number_format($order->payment->amount_received, 0, ',', '.') }} đ</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Tiền thừa trả khách:</span>
                            <span>{{ number_format($order->payment->change_amount, 0, ',', '.') }} đ</span>
                        </div>
                    </div>
                @endif

                @if($order->refund)
                    <hr>
                    <div class="alert alert-danger mb-0 small">
                        <div class="fw-bold mb-1">ĐƠN ĐÃ HOÀN TIỀN ({{ number_format($order->refund->amount, 0, ',', '.') }} đ)</div>
                        <div>Lý do: {{ $order->refund->reason }}</div>
                        <div>Điểm đã thu hồi: -{{ $order->refund->points_clawed_back }} điểm{{ $order->refund->points_shortfall > 0 ? ' (Thiếu ' . $order->refund->points_shortfall . ' điểm)' : '' }}</div>
                        <div>Người thực hiện: {{ $order->refund->staff?->name ?? ('#' . $order->refund->refunded_by) }}</div>
                        <div>Thời gian: {{ $order->refund->created_at?->format('H:i d/m/Y') }}</div>
                    </div>
                @elseif($order->payment_status === 'paid')
                    <hr>
                    <form method="POST" action="{{ route('admin.orders.refund', $order->id) }}" onsubmit="return confirm('Xác nhận ghi nhận hoàn tiền và hủy đơn đã thanh toán này?')">
                        @csrf
                        <label for="refundReasonInput" class="form-label small fw-semibold text-danger">Hoàn tiền & Hủy đơn đã thanh toán</label>
                        <input type="text" id="refundReasonInput" name="reason" class="form-control form-control-sm mb-2" aria-label="Lý do hoàn tiền" placeholder="Nhập lý do hoàn tiền..." required>
                        <button type="submit" class="btn btn-sm btn-danger w-100">Xác nhận Hoàn tiền</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
