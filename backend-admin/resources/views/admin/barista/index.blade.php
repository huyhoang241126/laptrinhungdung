@extends('admin.layouts.app')

@section('title', 'Màn hình Pha chế, Thu tiền & In Tem Ly gần thời gian thực (polling)')

@section('styles')
<style>
    .kanban-col {
        background-color: #EFEAE4;
        border-radius: 16px;
        padding: 12px;
        min-height: 540px;
        border: 1px solid #DFD5C8;
    }
    .kanban-header {
        font-weight: 700;
        padding: 10px 14px;
        border-radius: 12px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .order-ticket {
        background: #FFFFFF;
        border-radius: 14px;
        padding: 14px;
        margin-bottom: 12px;
        border: 1px solid #E5DCCB;
        box-shadow: 0 3px 10px rgba(44, 30, 22, 0.06);
    }
    .order-ticket.ticket-urgent {
        border: 2px solid #EA580C;
        background-color: #FFFBEB;
    }
    .table-pill {
        font-size: 0.98rem;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 10px;
        background-color: #2C1E16;
        color: #F8F5F2;
    }
    .takeaway-pill {
        font-size: 0.98rem;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 10px;
        background-color: #9A3412;
        color: #FFF7ED;
    }
    .queue-pill {
        font-size: 1rem;
        font-weight: 900;
        padding: 4px 10px;
        border-radius: 10px;
        background-color: #FDE68A;
        color: #4A3222;
        border: 1px solid #D97706;
    }
    .item-note-red {
        color: #DC2626;
        font-weight: 700;
        font-size: 0.85rem;
    }
    .item-option-line {
        color: #4A3222;
        font-size: 0.84rem;
        padding-left: 10px;
    }
    .transfer-box {
        background-color: #F8FAFC;
        border: 1px dashed #94A3B8;
        border-radius: 8px;
        padding: 8px 10px;
        font-family: monospace;
        font-weight: 700;
        font-size: 0.88rem;
    }
    .cash-box {
        background-color: #F0FDF4;
        border: 1px solid #86EFAC;
        border-radius: 10px;
        padding: 8px 10px;
    }
    [data-bs-theme="dark"] .kanban-col {
        background-color: #211915;
        border-color: #3D3028;
    }
    [data-bs-theme="dark"] .order-ticket {
        background: #2C221C;
        border-color: #47382F;
        color: #F3ECE5;
    }
    [data-bs-theme="dark"] .order-ticket.ticket-urgent {
        background-color: #3B2314;
        border-color: #EA580C;
    }
    [data-bs-theme="dark"] .item-option-line {
        color: #D7C7B8;
    }
    [data-bs-theme="dark"] .transfer-box {
        background-color: #1B1512;
        border-color: #64748B;
        color: #F8FAFC;
    }
    [data-bs-theme="dark"] .cash-box {
        background-color: #142B1E;
        border-color: #22C55E;
        color: #DCFCE7;
    }
</style>
@endsection

@section('content')
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">
            <i class="bi bi-fire text-danger me-1"></i>Màn hình Pha chế, Thu tiền & In Tem Ly
        </h1>
        <p class="text-muted small mb-0">
            Tự động đồng bộ mỗi 5 giây không tải lại trang &bull; Lần cập nhật cuối: <strong id="lastSyncTime">--:--:--</strong>
        </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" id="soundToggleBtn" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold">
            <i class="bi bi-volume-up-fill me-1" id="soundIcon"></i><span id="soundLabel">Âm báo: Đang bật</span>
        </button>
        <button type="button" id="manualRefreshBtn" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-arrow-clockwise me-1"></i>Làm mới ngay
        </button>
    </div>
</div>

<div id="baristaToast" class="alert alert-info py-2 px-3 d-none shadow-sm"></div>

<!-- Kanban 3 Cột -->
<div class="row g-3 mb-4">
    <!-- CỘT 1: Chờ thu tiền (VietQR & Tiền mặt) -->
    <div class="col-12 col-lg-4">
        <div class="kanban-col">
            <div class="kanban-header bg-warning-subtle text-warning-emphasis border border-warning">
                <span><i class="bi bi-cash-coin me-1"></i>1. Chờ thu tiền (VietQR / Tiền mặt)</span>
                <span class="badge bg-warning text-dark rounded-pill" id="countAwaiting">0</span>
            </div>
            <div id="colAwaiting">
                <div class="text-center text-muted py-5 small">Đang tải đơn chờ thu tiền...</div>
            </div>
        </div>
    </div>

    <!-- CỘT 2: Chờ pha chế -->
    <div class="col-12 col-lg-4">
        <div class="kanban-col">
            <div class="kanban-header bg-danger-subtle text-danger-emphasis border border-danger">
                <span><i class="bi bi-hourglass-split me-1"></i>2. Chờ pha chế (Đã thu tiền)</span>
                <span class="badge bg-danger rounded-pill" id="countWaiting">0</span>
            </div>
            <div id="colWaiting">
                <div class="text-center text-muted py-5 small">Đang tải đơn chờ pha chế...</div>
            </div>
        </div>
    </div>

    <!-- CỘT 3: Đang pha chế -->
    <div class="col-12 col-lg-4">
        <div class="kanban-col">
            <div class="kanban-header bg-primary-subtle text-primary-emphasis border border-primary">
                <span><i class="bi bi-cup-hot-fill me-1"></i>3. Đang pha chế</span>
                <span class="badge bg-primary rounded-pill" id="countPreparing">0</span>
            </div>
            <div id="colPreparing">
                <div class="text-center text-muted py-5 small">Đang tải đơn đang pha chế...</div>
            </div>
        </div>
    </div>
</div>

<!-- Bảng gọn: Đơn vừa lên món hôm nay -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-check2-circle text-success me-2"></i>Đơn vừa lên món hôm nay (10 đơn gần nhất)</span>
        <span class="badge bg-success-subtle text-success" id="countServed">0 đơn</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>STT / Mã đơn</th>
                    <th>Phục vụ</th>
                    <th>Khách hàng</th>
                    <th>Món đã phục vụ</th>
                    <th class="text-end">Thành tiền</th>
                    <th class="text-end">In ấn / Hoàn tiền</th>
                </tr>
            </thead>
            <tbody id="recentServedBody">
                <tr><td colspan="6" class="text-center text-muted py-3">Chưa có đơn hoàn tất trong hôm nay.</td></tr>
            </tbody>
        </table>
    </div>
</div>
<!-- Modal Hoàn tiền đơn đã thanh toán -->
<div class="modal fade" id="baristaRefundModal" tabindex="-1" aria-labelledby="baristaRefundModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-danger-subtle bg-danger-subtle text-danger-emphasis">
                <h5 class="modal-title fw-bold" id="baristaRefundModalLabel">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>Hoàn tiền &amp; Hủy đơn hàng
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form id="baristaRefundForm">
                <div class="modal-body">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        Thao tác này sẽ hoàn tiền đơn đã thanh toán, thu hồi điểm đã cộng (nếu có) và hoàn lại voucher vào ví khách hàng.
                    </div>
                    <div class="border rounded-3 p-3 mb-3 bg-body-tertiary">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Mã đơn hàng:</span>
                            <strong id="refundModalOrderCode">--</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Số tiền hoàn lại:</span>
                            <strong class="text-danger fs-5" id="refundModalAmount">0 đ</strong>
                        </div>
                    </div>
                    <div>
                        <label for="refundModalReason" class="form-label fw-semibold">
                            Lý do hoàn tiền <span class="text-danger">*</span>
                        </label>
                        <textarea
                            id="refundModalReason"
                            class="form-control"
                            rows="3"
                            maxlength="255"
                            placeholder="Nhập rõ lý do hoàn tiền (VD: Khách đổi ý, hết nguyên liệu, pha nhầm món)..."
                            required
                        ></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" id="refundModalSubmitBtn" class="btn btn-danger fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Xác nhận Hoàn tiền
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const feedUrl = @json(route('admin.barista.feed'));
    const baseActionUrl = @json(url('/project/barista/orders'));

    let soundEnabled = true;
    let isFirstLoad = true;
    let knownAlertIds = new Set();
    const cashInputCache = {};

    function formatVnd(n) {
        return Number(n || 0).toLocaleString('vi-VN') + ' đ';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function playNotificationDing() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1320, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.18, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.55);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.55);
        } catch (_) {}
    }

    function showToast(msg, isError = false) {
        const el = document.getElementById('baristaToast');
        if (!el) return;
        el.className = `alert ${isError ? 'alert-danger' : 'alert-success'} py-2 px-3 shadow-sm`;
        el.textContent = msg;
        setTimeout(() => el.classList.add('d-none'), 4000);
    }

    function renderLocationHeader(order) {
        const stt = order.queue_number ? `#${String(order.queue_number).padStart(2, '0')}` : `#${order.id}`;
        const locationBadge = order.order_type === 'takeaway'
            ? '<span class="takeaway-pill">MANG ĐI</span>'
            : `<span class="table-pill">${order.table_number ? `BÀN ${escapeHtml(order.table_number)}` : '—'}</span>`;

        return `
            <div class="d-flex align-items-center gap-1">
                <span class="queue-pill">${escapeHtml(stt)}</span>
                ${locationBadge}
            </div>
        `;
    }

    function renderItemsList(items) {
        return (items || []).map(item => {
            const optsHtml = (item.options || []).map(opt => {
                const extraText = Number(opt.extra_price || 0) > 0 ? ` (+${formatVnd(opt.extra_price)})` : '';
                const prefix = opt.group_name ? `${escapeHtml(opt.group_name)}: ` : '';
                return `<div class="item-option-line">&bull; ${prefix}<strong>${escapeHtml(opt.option_name)}</strong>${extraText}</div>`;
            }).join('');

            return `
                <div class="py-1 border-bottom border-light-subtle">
                    <div class="d-flex justify-content-between fw-semibold">
                        <span>${item.quantity}x ${escapeHtml(item.product_name)}</span>
                        <span class="text-muted small">${formatVnd(item.amount)}</span>
                    </div>
                    ${optsHtml}
                    ${item.note ? `<div class="item-note-red"><i class="bi bi-exclamation-circle-fill me-1"></i>Ghi chú: ${escapeHtml(item.note)}</div>` : ''}
                </div>
            `;
        }).join('');
    }

    function renderAwaitingCard(order) {
        const isPendingVerify = order.payment_status === 'pending_verification';
        const isPendingCash = order.payment_method === 'pending_cash';
        const defaultCash = cashInputCache[order.id] != null ? cashInputCache[order.id] : order.final_amount;
        const previewChange = Math.max(0, Number(defaultCash || 0) - Number(order.final_amount || 0));

        let statusBadge = '<span class="badge bg-secondary-subtle text-secondary">Chờ khách CK</span>';
        if (isPendingVerify) {
            statusBadge = '<span class="badge bg-warning text-dark fw-bold"><i class="bi bi-bell-fill me-1"></i>Khách báo đã CK</span>';
        } else if (isPendingCash) {
            statusBadge = '<span class="badge bg-success-subtle text-success border border-success fw-bold">Tiền mặt tại quầy</span>';
        }

        const paymentSection = isPendingCash
            ? `
                <div class="cash-box mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-success-emphasis">Cần thu tiền mặt:</span>
                        <span class="fs-5 fw-bold text-danger">${formatVnd(order.final_amount)}</span>
                    </div>
                    <label class="form-label small mb-1">Tiền khách đưa (VND):</label>
                    <input
                        type="number"
                        id="cashReceived_${order.id}"
                        class="form-control form-control-sm fw-bold"
                        min="${order.final_amount}"
                        step="1000"
                        value="${escapeHtml(defaultCash)}"
                        oninput="window.baristaUpdateCashChange(${order.id}, ${order.final_amount}, this.value)"
                    >
                    <div class="d-flex justify-content-between small mt-1">
                        <span class="text-muted">Tiền thừa trả khách:</span>
                        <strong id="cashChange_${order.id}" class="text-success">${formatVnd(previewChange)}</strong>
                    </div>
                </div>
            `
            : `
                <div class="transfer-box mb-2">
                    <div class="text-muted small fw-normal">Nội dung CK & Số tiền cần nhận:</div>
                    <div class="text-primary">${escapeHtml(order.transfer_content)}</div>
                    <div class="fs-5 text-danger">${formatVnd(order.final_amount)}</div>
                </div>
            `;

        const confirmBtn = isPendingCash
            ? `
                <button type="button" class="btn btn-sm btn-success flex-grow-1 fw-semibold" onclick="window.baristaConfirmCashPayment(${order.id}, ${order.final_amount})">
                    <i class="bi bi-cash-stack me-1"></i>Thu tiền mặt & Pha chế
                </button>
            `
            : `
                <button type="button" class="btn btn-sm btn-success flex-grow-1 fw-semibold" onclick="window.baristaConfirmPayment(${order.id})">
                    <i class="bi bi-check2-circle me-1"></i>Đã nhận tiền (Chuyển pha chế)
                </button>
            `;

        return `
            <div class="order-ticket ${(isPendingVerify || isPendingCash) ? 'ticket-urgent' : ''}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    ${renderLocationHeader(order)}
                    ${statusBadge}
                </div>
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span class="fw-bold text-dark">${escapeHtml(order.order_code)}</span>
                    <span>Lúc ${escapeHtml(order.order_time)}${order.expires_time ? ' &bull; Hạn ' + escapeHtml(order.expires_time) : ''}</span>
                </div>
                <div class="small mb-2">Khách: <strong>${escapeHtml(order.customer_name)}</strong> ${order.customer_phone ? '(' + escapeHtml(order.customer_phone) + ')' : ''}</div>
                ${paymentSection}
                <div class="mb-3">${renderItemsList(order.items)}</div>
                <div class="d-flex gap-2">
                    ${confirmBtn}
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="window.baristaCancelOrder(${order.id}, '${escapeHtml(order.order_code)}')">
                        Hủy
                    </button>
                </div>
            </div>
        `;
    }

    function renderPrepCard(order, nextActionStatus) {
        const isWaiting = nextActionStatus === 'preparing';
        return `
            <div class="order-ticket">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    ${renderLocationHeader(order)}
                    <span class="badge ${order.payment_badge === 'VOUCHER 0Đ' ? 'bg-info text-dark' : 'bg-success'}">${escapeHtml(order.payment_badge)}</span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span class="fw-bold text-dark">${escapeHtml(order.order_code)}</span>
                    <span>Chờ ${order.minutes_ago} phút${order.estimated_ready_time ? ' &bull; Dự kiến ' + escapeHtml(order.estimated_ready_time) : ''}</span>
                </div>
                <div class="mb-3">${renderItemsList(order.items)}</div>
                <div class="d-flex gap-2 mb-2">
                    ${isWaiting
                        ? `<button type="button" class="btn btn-sm btn-primary flex-grow-1 fw-semibold" onclick="window.baristaUpdateStatus(${order.id}, 'preparing')">
                               <i class="bi bi-play-fill me-1"></i>Bắt đầu pha chế
                           </button>`
                        : `<button type="button" class="btn btn-sm btn-success flex-grow-1 fw-semibold" onclick="window.baristaUpdateStatus(${order.id}, 'served')">
                               <i class="bi bi-check-all me-1"></i>Đã lên món (Hoàn tất)
                           </button>`}
                </div>
                <div class="d-flex flex-wrap gap-1">
                    <a href="${escapeHtml(order.labels_url)}?autoprint=1" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1" title="In Tem Dán Ly 50x30mm">
                        <i class="bi bi-tag-fill me-1"></i>In Tem Ly
                    </a>
                    <a href="${escapeHtml(order.print_url)}?autoprint=1" target="_blank" class="btn btn-sm btn-outline-dark flex-grow-1" title="In Bill Nhiệt 80mm">
                        <i class="bi bi-printer-fill me-1"></i>In Bill 80mm
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="window.baristaRefundOrder(${order.id}, '${escapeHtml(order.order_code)}', ${Number(order.final_amount || 0)})" title="Hoàn tiền & Hủy đơn đã thanh toán">
                        Hoàn tiền
                    </button>
                </div>
            </div>
        `;
    }

    async function loadFeed() {
        // Không ghi đè DOM khi nhân viên đang gõ vào ô nhập tiền mặt
        if (document.activeElement && document.activeElement.id && document.activeElement.id.startsWith('cashReceived_')) {
            return;
        }

        try {
            const res = await fetch(feedUrl, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();

            document.getElementById('lastSyncTime').textContent = data.server_time || '--:--:--';

            const awaiting = data.awaiting_payment || [];
            const waiting = data.waiting || [];
            const preparing = data.preparing || [];
            const served = data.recent_served || [];

            const currentAlertIds = new Set();
            let hasNewAlert = false;
            awaiting.forEach(o => {
                const key = `pay_${o.id}_${o.payment_status}_${o.payment_method}`;
                currentAlertIds.add(key);
                if (!isFirstLoad && !knownAlertIds.has(key)) hasNewAlert = true;
            });
            waiting.forEach(o => {
                const key = `wait_${o.id}`;
                currentAlertIds.add(key);
                if (!isFirstLoad && !knownAlertIds.has(key)) hasNewAlert = true;
            });
            knownAlertIds = currentAlertIds;
            if (hasNewAlert) {
                playNotificationDing();
            }
            isFirstLoad = false;

            document.getElementById('countAwaiting').textContent = awaiting.length;
            document.getElementById('countWaiting').textContent = waiting.length;
            document.getElementById('countPreparing').textContent = preparing.length;
            document.getElementById('countServed').textContent = `${served.length} đơn`;

            document.getElementById('colAwaiting').innerHTML = awaiting.length
                ? awaiting.map(renderAwaitingCard).join('')
                : '<div class="text-center text-muted py-5 small">Không có đơn chờ thu tiền.</div>';

            document.getElementById('colWaiting').innerHTML = waiting.length
                ? waiting.map(o => renderPrepCard(o, 'preparing')).join('')
                : '<div class="text-center text-muted py-5 small">Chưa có đơn mới chờ pha chế.</div>';

            document.getElementById('colPreparing').innerHTML = preparing.length
                ? preparing.map(o => renderPrepCard(o, 'served')).join('')
                : '<div class="text-center text-muted py-5 small">Không có đơn đang pha chế.</div>';

            document.getElementById('recentServedBody').innerHTML = served.length
                ? served.map(o => {
                    const stt = o.queue_number ? `#${String(o.queue_number).padStart(2, '0')}` : `#${o.id}`;
                    const locLabel = o.order_type === 'takeaway'
                        ? '<span class="badge bg-warning text-dark">Mang đi</span>'
                        : (o.table_number ? `<span class="badge bg-dark">Bàn ${escapeHtml(o.table_number)}</span>` : '<span class="text-muted">—</span>');
                    return `
                        <tr>
                            <td><span class="badge bg-warning-subtle text-dark border me-1">${escapeHtml(stt)}</span><strong>${escapeHtml(o.order_code)}</strong></td>
                            <td>${locLabel}</td>
                            <td>${escapeHtml(o.customer_name)}</td>
                            <td class="small">${(o.items || []).map(i => `${i.quantity}x ${escapeHtml(i.product_name)}`).join(', ')}</td>
                            <td class="text-end fw-bold text-success">${formatVnd(o.final_amount)}</td>
                            <td class="text-end">
                                <a href="${escapeHtml(o.labels_url)}?autoprint=1" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-tag"></i> Tem Ly
                                </a>
                                <a href="${escapeHtml(o.print_url)}?autoprint=1" target="_blank" class="btn btn-sm btn-outline-dark">
                                    <i class="bi bi-printer"></i> Bill 80mm
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="window.baristaRefundOrder(${o.id}, '${escapeHtml(o.order_code)}', ${Number(o.final_amount || 0)})">
                                    Hoàn tiền
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('')
                : '<tr><td colspan="6" class="text-center text-muted py-3">Chưa có đơn hoàn tất trong hôm nay.</td></tr>';
        } catch (_) {}
    }

    async function postAction(url, bodyObj = {}) {
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(bodyObj)
            });
            const payload = await res.json();
            if (!res.ok) {
                const firstErr = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                showToast(firstErr || payload.message || 'Thao tác không thành công.', true);
                return;
            }
            showToast(payload.message || 'Cập nhật thành công.');
            await loadFeed();
        } catch (_) {
            showToast('Mất kết nối tới máy chủ.', true);
        }
    }

    window.baristaUpdateCashChange = function (orderId, finalAmount, rawVal) {
        cashInputCache[orderId] = rawVal;
        const changeEl = document.getElementById(`cashChange_${orderId}`);
        if (!changeEl) return;
        const diff = Number(rawVal || 0) - Number(finalAmount || 0);
        changeEl.textContent = diff >= 0 ? formatVnd(diff) : 'Chưa đủ tiền';
        changeEl.className = diff >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
    };

    window.baristaConfirmPayment = function (orderId) {
        postAction(`${baseActionUrl}/${orderId}/confirm-payment`);
    };

    window.baristaConfirmCashPayment = function (orderId, finalAmount) {
        const inputEl = document.getElementById(`cashReceived_${orderId}`);
        const amountReceived = Number(inputEl ? inputEl.value : finalAmount);
        if (!Number.isFinite(amountReceived) || amountReceived < finalAmount) {
            showToast('Số tiền khách đưa chưa đủ để thanh toán đơn hàng.', true);
            return;
        }
        delete cashInputCache[orderId];
        if (inputEl) inputEl.blur();
        postAction(`${baseActionUrl}/${orderId}/confirm-payment`, { amount_received: Math.round(amountReceived) });
    };

    window.baristaUpdateStatus = function (orderId, nextStatus) {
        postAction(`${baseActionUrl}/${orderId}/status`, { status: nextStatus });
    };

    window.baristaCancelOrder = function (orderId, orderCode) {
        const reason = window.prompt(`Nhập lý do hủy đơn ${orderCode}:`, 'Khách không thanh toán / Hủy yêu cầu');
        if (reason === null) return;
        postAction(`${baseActionUrl}/${orderId}/cancel`, { reason });
    };

    let pendingRefundOrder = null;

    window.baristaRefundOrder = function (orderId, orderCode, finalAmount) {
        pendingRefundOrder = {
            id: orderId,
            code: orderCode,
            amount: Number(finalAmount || 0),
        };
        document.getElementById('refundModalOrderCode').textContent = orderCode || `#${orderId}`;
        document.getElementById('refundModalAmount').textContent = formatVnd(pendingRefundOrder.amount);
        const reasonEl = document.getElementById('refundModalReason');
        if (reasonEl) {
            reasonEl.value = '';
        }
        const modalEl = document.getElementById('baristaRefundModal');
        if (modalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            setTimeout(() => reasonEl?.focus(), 200);
        }
    };

    document.getElementById('baristaRefundForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!pendingRefundOrder) return;

        const reasonEl = document.getElementById('refundModalReason');
        const reason = String(reasonEl?.value || '').trim();
        if (!reason) {
            showToast('Vui lòng nhập lý do hoàn tiền.', true);
            reasonEl?.focus();
            return;
        }

        const confirmed = window.confirm(
            `Xác nhận HOÀN TIỀN ${formatVnd(pendingRefundOrder.amount)} cho đơn ${pendingRefundOrder.code}?\nLý do: ${reason}`
        );
        if (!confirmed) return;

        const submitBtn = document.getElementById('refundModalSubmitBtn');
        if (submitBtn) submitBtn.disabled = true;
        try {
            await postAction(`${baseActionUrl}/${pendingRefundOrder.id}/refund`, { reason });
            const modalEl = document.getElementById('baristaRefundModal');
            if (modalEl && window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            pendingRefundOrder = null;
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    document.getElementById('soundToggleBtn')?.addEventListener('click', function () {
        soundEnabled = !soundEnabled;
        document.getElementById('soundLabel').textContent = soundEnabled ? 'Âm báo: Đang bật' : 'Âm báo: Đã tắt';
        document.getElementById('soundIcon').className = soundEnabled ? 'bi bi-volume-up-fill me-1' : 'bi bi-volume-mute-fill me-1';
        this.className = soundEnabled ? 'btn btn-sm btn-warning rounded-pill px-3 fw-semibold' : 'btn btn-sm btn-outline-secondary rounded-pill px-3';
        if (soundEnabled) playNotificationDing();
    });

    document.getElementById('manualRefreshBtn')?.addEventListener('click', loadFeed);

    loadFeed();
    setInterval(loadFeed, 5000);
})();
</script>
@endsection
