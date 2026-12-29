@extends('admin.layouts.app')

@section('title', 'Quản lý Bàn ăn, Mã QR Đặt món & Đặt bàn')

@section('styles')
<style>
    .table-card {
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .table-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(44, 30, 22, 0.12);
    }
    .table-card-clickable {
        cursor: pointer;
    }
    .table-card-clickable:focus-visible {
        outline: 2px solid var(--coffee-accent, #C87D55);
        outline-offset: -2px;
        border-radius: calc(var(--bs-card-border-radius, 0.375rem) - 1px);
    }
</style>
@endsection

@section('content')
@php
    $isAdmin = auth()->user()?->isAdmin();
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Sơ đồ Bàn & Mã QR Đặt món tại Bàn</h1>
        <p class="text-muted small mb-0">
            Mỗi bàn có một mã QR định danh riêng. Nhấn trực tiếp vào thẻ bàn để xem món đang gọi &amp; thời gian chờ; có thể làm mới mã QR bất kỳ lúc nào.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-outline-secondary rounded-pill px-3" onclick="window.location.reload()">
            <i class="bi bi-arrow-clockwise me-1"></i>Làm mới
        </button>
        <a href="{{ route('admin.tables.qr-print-all') }}" target="_blank" class="btn btn-coffee rounded-pill px-3">
            <i class="bi bi-printer-fill me-1"></i>In tất cả 10 thẻ QR để bàn
        </a>
    </div>
</div>

<!-- Lưới 10 bàn kèm Mã QR trực tiếp -->
<div class="row g-3 mb-4">
    @foreach($tables as $t)
        @php
            $summary = $tableSummaries[$t->id] ?? ['mode' => 'empty'];
        @endphp
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
            <div class="card h-100 table-card {{ $t->status === 'occupied' ? 'border-danger' : 'border-success' }}">
                <div
                    class="table-card-clickable flex-grow-1 d-flex flex-column"
                    data-table-id="{{ $t->id }}"
                    data-table-number="{{ $t->table_number }}"
                    data-orders-url="{{ route('admin.tables.current-orders', $t->id) }}"
                    role="button"
                    tabindex="0"
                    title="Nhấn để xem món bàn số {{ $t->table_number }} đang gọi"
                    aria-label="Xem món bàn số {{ $t->table_number }} đang gọi"
                >
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-6">BÀN SỐ {{ $t->table_number }}</span>
                        @if($t->status === 'occupied')
                            <span class="badge bg-danger">Có khách ({{ $t->capacity }} ghế)</span>
                        @else
                            <span class="badge bg-success">Bàn trống ({{ $t->capacity }} ghế)</span>
                        @endif
                    </div>
                    <div class="card-body pb-2 text-center d-flex flex-column align-items-center justify-content-between">
                        <div class="p-2 bg-white border rounded-3 mb-2 qr-box" data-qr-payload="COFFEE_QR|{{ $t->qr_token }}"></div>

                        <div class="mb-1 w-100">
                            @if(($summary['mode'] ?? 'empty') === 'waiting_food')
                                <span class="badge rounded-pill {{ !empty($summary['is_overdue']) ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-warning-subtle text-dark border border-warning-subtle' }} px-2 py-1">
                                    <i class="bi bi-clock-history me-1"></i>{{ $summary['total_items_count'] }} món · Chờ <span class="js-live-duration" data-since-iso="{{ $summary['wait_since_iso'] }}">{{ $summary['wait_label'] }}</span>
                                </span>
                            @elseif(($summary['mode'] ?? 'empty') === 'all_served')
                                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check2-circle me-1"></i>{{ $summary['total_items_count'] }} món · Đã lên đủ (Ngồi <span class="js-live-duration" data-since-iso="{{ $summary['wait_since_iso'] }}">{{ $summary['wait_label'] }}</span>)
                                </span>
                            @elseif(($summary['mode'] ?? 'empty') === 'occupied_no_order')
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary border px-2 py-1">
                                    Đang có khách · Chưa có món
                                </span>
                            @else
                                <div class="text-muted" style="font-size: 0.76rem;">
                                    <i class="bi bi-hand-index-thumb me-1"></i>Nhấn thẻ để xem món
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="px-3 pb-3 pt-1 d-flex flex-wrap gap-1 justify-content-center w-100">
                        <button
                            type="button"
                            class="btn btn-sm {{ ($summary['mode'] ?? 'empty') === 'waiting_food' ? 'btn-primary' : 'btn-outline-primary' }} js-open-table-orders"
                            data-table-id="{{ $t->id }}"
                            data-table-number="{{ $t->table_number }}"
                            data-orders-url="{{ route('admin.tables.current-orders', $t->id) }}"
                        >
                            <i class="bi bi-cup-hot"></i> Xem món{{ ($summary['total_items_count'] ?? 0) > 0 ? ' ('.$summary['total_items_count'].')' : '' }}
                        </button>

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
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Xóa Bàn số {{ $t->table_number }}"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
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
                            <label for="newTableNumber" class="form-label small fw-semibold">Số bàn</label>
                            <input type="number" id="newTableNumber" name="table_number" class="form-control" min="1" placeholder="11" required>
                        </div>
                        <div class="col-6">
                            <label for="newTableCapacity" class="form-label small fw-semibold">Sức chứa</label>
                            <input type="number" id="newTableCapacity" name="capacity" class="form-control" min="1" value="4" required>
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
                        <input type="text" name="customer_name" class="form-control form-control-sm" aria-label="Tên khách đặt" placeholder="Tên khách đặt" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="customer_phone" class="form-control form-control-sm" aria-label="Số điện thoại khách đặt" placeholder="Số điện thoại" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="guest_count" class="form-control form-control-sm" aria-label="Số lượng khách" min="1" value="2" required>
                    </div>
                    <div class="col-md-2">
                        <select name="table_id" class="form-select form-select-sm" aria-label="Chọn bàn đặt trước" required>
                            @foreach($tables as $t)
                                <option value="{{ $t->id }}">Bàn {{ $t->table_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="datetime-local" name="reservation_time" class="form-control form-control-sm" aria-label="Thời gian đặt bàn" value="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required>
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

<!-- Modal Chi tiết Món đang gọi & Thời gian chờ theo Bàn -->
<div class="modal fade" id="tableOrdersModal" tabindex="-1" aria-labelledby="tableOrdersModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="modal-title fw-bold mb-0" id="tableOrdersModalTitle">Chi tiết Bàn</h5>
                    <span id="tableOrdersModalStatusBadge" class="badge bg-secondary"></span>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="tableOrdersRefreshBtn" title="Tải lại món của bàn">
                        <i class="bi bi-arrow-clockwise"></i> Làm mới
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
            </div>
            <div class="modal-body" id="tableOrdersModalBody">
                <div class="text-center py-4 text-muted">Đang tải thông tin món...</div>
            </div>
            <div class="modal-footer justify-content-between">
                <a href="{{ route('admin.barista.index') }}" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-fire me-1 text-warning"></i>Mở màn hình Pha chế
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof QRCode !== 'undefined') {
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
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatVnd(amount) {
            return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + 'đ';
        }

        function formatDurationFromIso(isoString, serverNowMs) {
            if (!isoString) return '';
            const sinceMs = Date.parse(isoString);
            if (Number.isNaN(sinceMs)) return '';
            const nowMs = serverNowMs || Date.now();
            const minutes = Math.max(0, Math.floor((nowMs - sinceMs) / 60000));
            if (minutes < 1) return '< 1 phút';
            if (minutes < 60) return minutes + ' phút';
            const hours = Math.floor(minutes / 60);
            const rem = minutes % 60;
            return rem > 0 ? (hours + ' giờ ' + rem + ' phút') : (hours + ' giờ');
        }

        function refreshLiveDurations() {
            document.querySelectorAll('.js-live-duration[data-since-iso]').forEach(function (el) {
                const iso = el.getAttribute('data-since-iso');
                const label = formatDurationFromIso(iso);
                if (label) {
                    el.textContent = label;
                }
            });
        }

        setInterval(refreshLiveDurations, 30000);

        const modalEl = document.getElementById('tableOrdersModal');
        const modalTitleEl = document.getElementById('tableOrdersModalTitle');
        const modalBadgeEl = document.getElementById('tableOrdersModalStatusBadge');
        const modalBodyEl = document.getElementById('tableOrdersModalBody');
        const refreshBtn = document.getElementById('tableOrdersRefreshBtn');

        if (!modalEl || typeof bootstrap === 'undefined') {
            return;
        }

        const tableModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        let activeOrdersUrl = '';

        // Blur phần tử đang focus bên trong modal khi đóng để tránh cảnh báo aria-hidden
        modalEl.addEventListener('hide.bs.modal', function () {
            if (document.activeElement && modalEl.contains(document.activeElement) && typeof document.activeElement.blur === 'function') {
                document.activeElement.blur();
            }
        });

        function renderSummaryBanner(data) {
            const summary = data.summary || {};
            const table = data.table || {};
            const mode = summary.mode || 'empty';
            const serverNowMs = data.server_time ? Date.parse(data.server_time) : Date.now();

            if (mode === 'waiting_food') {
                const alertCls = summary.is_overdue ? 'alert-danger' : 'alert-warning';
                const liveText = escapeHtml(summary.wait_label || formatDurationFromIso(summary.wait_since_iso, serverNowMs) || '< 1 phút');
                const etaHtml = summary.estimated_ready_label
                    ? '<span class="ms-2 small">· Dự kiến xong lúc <strong>' + escapeHtml(summary.estimated_ready_label) + '</strong></span>'
                    : '';
                const overdueNote = summary.is_overdue
                    ? '<div class="small mt-1 fw-semibold">Lưu ý: Bàn đã chờ từ 15 phút trở lên, ưu tiên kiểm tra tiến độ pha chế.</div>'
                    : '';

                return `
                    <div class="alert ${alertCls} mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <i class="bi bi-clock-history me-1"></i>
                                <strong>Đang chờ món:</strong>
                                <span class="js-live-duration fw-bold" data-since-iso="${escapeHtml(summary.wait_since_iso || '')}">${liveText}</span>
                                ${etaHtml}
                            </div>
                            <span class="badge bg-dark">${Number(summary.total_items_count || 0)} món (${Number(summary.waiting_orders_count || 0)} đơn chưa lên)</span>
                        </div>
                        ${overdueNote}
                    </div>
                `;
            }

            if (mode === 'all_served') {
                const liveText = escapeHtml(summary.wait_label || formatDurationFromIso(summary.wait_since_iso, serverNowMs) || '< 1 phút');
                return `
                    <div class="alert alert-success mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <i class="bi bi-check2-circle me-1"></i>
                                <strong>Đã lên đủ món</strong>
                                <span class="ms-2">· Khách đã ngồi: <span class="js-live-duration fw-bold" data-since-iso="${escapeHtml(summary.wait_since_iso || '')}">${liveText}</span></span>
                            </div>
                            <span class="badge bg-success">${Number(summary.total_items_count || 0)} món</span>
                        </div>
                    </div>
                `;
            }

            if (mode === 'occupied_no_order') {
                const seated = table.occupied_at_label ? ' (từ ' + escapeHtml(table.occupied_at_label) + ')' : '';
                return `
                    <div class="alert alert-secondary mb-3">
                        <i class="bi bi-person-check me-1"></i>
                        Bàn đang ở trạng thái <strong>Có khách</strong>${seated} — hiện chưa có đơn món nào trong phiên này.
                    </div>
                `;
            }

            return `
                <div class="alert alert-light border mb-0 text-center py-4">
                    <i class="bi bi-cup-hot fs-4 d-block mb-2 text-muted"></i>
                    <strong>Bàn đang trống — hiện chưa có món nào.</strong>
                </div>
            `;
        }

        function renderOrdersList(orders, serverTime) {
            if (!orders || !orders.length) {
                return '';
            }

            const serverNowMs = serverTime ? Date.parse(serverTime) : Date.now();

            return orders.map(function (order) {
                const queueHtml = order.queue_number
                    ? `<span class="badge bg-dark-subtle text-dark border">STT #${Number(order.queue_number)}</span>`
                    : '';
                const waitBadgeHtml = order.is_waiting_food
                    ? `<span class="badge bg-warning-subtle text-dark border border-warning-subtle">Chờ <span class="js-live-duration" data-since-iso="${escapeHtml(order.wait_since_iso || '')}">${escapeHtml(order.wait_label || formatDurationFromIso(order.wait_since_iso, serverNowMs))}</span></span>`
                    : '';

                const itemsHtml = (order.items || []).map(function (item) {
                    const optsText = (item.options || []).map(function (opt) {
                        return opt.extra_price > 0
                            ? `${escapeHtml(opt.option_name)} (+${formatVnd(opt.extra_price)})`
                            : escapeHtml(opt.option_name);
                    }).join(' · ');

                    const optsHtml = optsText
                        ? `<div class="small text-muted">${optsText}</div>`
                        : '';
                    const noteHtml = item.note
                        ? `<div class="small fst-italic text-danger mt-1">Ghi chú: ${escapeHtml(item.note)}</div>`
                        : '';

                    return `
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <span class="fw-semibold">${Number(item.quantity || 1)} × ${escapeHtml(item.product_name)}</span>
                                    ${optsHtml}
                                    ${noteHtml}
                                </div>
                                <span class="fw-semibold text-nowrap">${formatVnd(item.amount)}</span>
                            </div>
                        </li>
                    `;
                }).join('');

                return `
                    <div class="card mb-3 border">
                        <div class="card-header bg-light py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <strong>${escapeHtml(order.order_code)}</strong>
                                ${queueHtml}
                                <span class="badge bg-${escapeHtml(order.status_tone || 'secondary')}">${escapeHtml(order.status_label)}</span>
                                ${waitBadgeHtml}
                            </div>
                            <div class="small text-muted">
                                Đặt lúc ${escapeHtml(order.order_date_label || '--:--')} · ${escapeHtml(order.payment_method_label || '')} · ${escapeHtml(order.customer_name || 'Khách lẻ')}
                            </div>
                        </div>
                        <div class="card-body py-2">
                            <ul class="list-group list-group-flush">${itemsHtml}</ul>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 mt-1 border-top">
                                <div class="d-flex gap-2">
                                    <a href="${escapeHtml(order.print_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
                                        <i class="bi bi-printer me-1"></i>In Bill
                                    </a>
                                    <a href="${escapeHtml(order.labels_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-tag me-1"></i>In Tem
                                    </a>
                                </div>
                                <div class="fw-bold">
                                    Tổng đơn: <span class="text-primary">${formatVnd(order.final_amount)}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function loadTableOrders(url, tableNumber) {
            activeOrdersUrl = url;
            modalTitleEl.textContent = 'Chi tiết Bàn số ' + tableNumber;
            modalBadgeEl.className = 'badge bg-secondary';
            modalBadgeEl.textContent = 'Đang tải...';
            modalBodyEl.innerHTML = '<div class="text-center py-4 text-muted">Đang tải danh sách món &amp; thời gian chờ...</div>';

            try {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }

                const data = await res.json();
                const table = data.table || {};
                const isOccupied = table.status === 'occupied';

                modalTitleEl.textContent = 'Chi tiết Bàn số ' + (table.table_number || tableNumber);
                modalBadgeEl.className = isOccupied ? 'badge bg-danger' : 'badge bg-success';
                modalBadgeEl.textContent = (isOccupied ? 'Có khách' : 'Bàn trống') + ' (' + (table.capacity || 0) + ' ghế)';

                modalBodyEl.innerHTML = renderSummaryBanner(data) + renderOrdersList(data.orders || [], data.server_time);
            } catch (err) {
                modalBadgeEl.className = 'badge bg-danger';
                modalBadgeEl.textContent = 'Lỗi tải dữ liệu';
                modalBodyEl.innerHTML = '<div class="alert alert-danger mb-0">Không thể tải thông tin bàn lúc này. Vui lòng thử lại.</div>';
            }
        }

        document.querySelectorAll('.js-open-table-orders').forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                const url = btn.getAttribute('data-orders-url');
                const tableNumber = btn.getAttribute('data-table-number') || '';
                if (!url) return;

                tableModal.show();
                loadTableOrders(url, tableNumber);
            });
        });

        document.querySelectorAll('.table-card-clickable').forEach(function (card) {
            function handleOpen(event) {
                if (event.target.closest('a, button, form, input, select, label')) {
                    return;
                }
                const url = card.getAttribute('data-orders-url');
                const tableNumber = card.getAttribute('data-table-number') || '';
                if (!url) return;

                tableModal.show();
                loadTableOrders(url, tableNumber);
            }

            card.addEventListener('click', handleOpen);
            card.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    if (event.target.closest('a, button, form, input')) return;
                    event.preventDefault();
                    handleOpen(event);
                }
            });
        });

        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                if (!activeOrdersUrl) return;
                const currentNumber = modalTitleEl.textContent.replace('Chi tiết Bàn số ', '');
                loadTableOrders(activeOrdersUrl, currentNumber);
            });
        }
    });
</script>
@endsection
