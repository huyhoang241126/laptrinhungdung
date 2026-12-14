# Sơ đồ Tuần tự (Sequence Diagrams) — Nghiệp vụ Cốt lõi

Các sơ đồ dưới đây phản ánh chính xác luồng xử lý hiện có trong `PrepaidOrderService`, `LoyaltyService`, `VietQrService` và `routes/console.php`.

---

## 1. Đặt món tại bàn, Thanh toán VietQR & Cộng điểm Loyalty

```mermaid
sequenceDiagram
    autonumber
    actor C as Khách hàng (Mobile App)
    participant API as CustomerOrderController / BaristaController
    participant POSvc as PrepaidOrderService
    participant OptSvc as ProductOptionService
    participant LoySvc as LoyaltyService
    participant VQr as VietQrService
    participant DB as MySQL 8 (Transaction + lockForUpdate)

    C->>API: POST /api/customer/orders (qr_token, items, customer_voucher_id, vietqr)
    API->>POSvc: createCustomerOrder()
    POSvc->>DB: BEGIN TRANSACTION
    POSvc->>DB: lockForUpdate() DiningTable & CustomerVoucher
    POSvc->>OptSvc: resolveOptionsForItem() -> snapshot tên + phụ phí
    POSvc->>LoySvc: calculateVoucherDiscount() (bỏ qua giá client gửi)
    POSvc->>DB: INSERT orders (unpaid, expires_at = +10m), order_items, order_item_options
    opt Có sử dụng Voucher
        POSvc->>DB: UPDATE customer_vouchers (status = used, order_id)
    end
    POSvc->>VQr: generateQrData(order) -> img.vietqr.io URL + COFFEE HD...
    POSvc->>DB: COMMIT
    API-->>C: 201 Created (order + vietqr)

    Note over C,DB: Khách quét mã trên App Ngân hàng rồi bấm "Tôi đã chuyển khoản"
    C->>API: POST /api/customer/orders/{id}/confirm-transfer
    API->>POSvc: markCustomerTransferred()
    alt auto_approve_demo = false (Mặc định)
        POSvc->>DB: UPDATE orders (payment_status = pending_verification, expires_at = null)
        API-->>C: Đã gửi xác nhận chuyển khoản
        Note over API: Thu ngân thấy thẻ đơn trên /project/barista (polling 5s)
        API->>POSvc: BaristaController@confirmPayment -> confirmPayment(order, staff)
    else auto_approve_demo = true
        POSvc->>POSvc: confirmPayment(order, null)
    end
    POSvc->>DB: BEGIN TRANSACTION + lockForUpdate(order, dining_table)
    POSvc->>DB: UPDATE orders (paid), INSERT payments, markOccupied(occupied_at)
    POSvc->>LoySvc: awardPoints() -> lockForUpdate(customer), hệ số hạng, INSERT point_transactions (earn)
    POSvc->>DB: COMMIT
    Note over C: Mobile polling GET /api/customer/orders/{id} thấy payment_status = paid
```

---

## 2. Hủy đơn thủ công & Tự động hủy đơn quá hạn

```mermaid
sequenceDiagram
    autonumber
    actor Actor as Khách hàng / Scheduler (orders:expire-unpaid)
    participant Svc as PrepaidOrderService
    participant DB as MySQL 8 (Transaction + lockForUpdate)

    alt Khách hủy đơn chưa thanh toán (POST /api/customer/orders/{id}/cancel)
        Actor->>Svc: cancelOrder(order, reason, customer)
        Svc->>DB: BEGIN TRANSACTION + lockForUpdate(order)
        Svc->>Svc: Kiểm tra ownership & chưa paid / chưa cancelled
    else Tác vụ định kỳ mỗi phút (ExpireUnpaidOrdersCommand)
        Actor->>Svc: expireSingleUnpaidOrder(orderId, now)
        Svc->>DB: BEGIN TRANSACTION + lockForUpdate(order)
        Svc->>Svc: Kiểm tra lại status=pending AND payment_status=unpaid AND expires_at <= now
        Note right of Svc: Nếu khách vừa chuyển sang pending_verification hoặc paid -> bỏ qua ngay
    end

    opt Có gắn customer_voucher_id
        Svc->>DB: lockForUpdate(customer_voucher) -> trả về status = unused, order_id = null
    end
    Svc->>DB: UPDATE orders (status = cancelled, preparation_status = cancelled)
    Svc->>Svc: releaseTableIfNoActiveOrders()
    Note right of Svc: Chỉ trả bàn về empty nếu bàn chưa có khách trước đó (occupied_at) và không còn đơn mở/đã trả tiền trong phiên
    Svc->>DB: COMMIT
```

---

## 3. Hoàn tiền đơn đã thanh toán (`refund`)

```mermaid
sequenceDiagram
    autonumber
    actor Staff as Thu ngân / Quản trị viên
    participant Ctrl as BaristaController / OrderController
    participant POSvc as PrepaidOrderService
    participant LoySvc as LoyaltyService
    participant DB as MySQL 8 (Transaction + lockForUpdate)

    Staff->>Ctrl: POST /project/barista/orders/{order}/refund (reason)
    Ctrl->>POSvc: refundPaidOrder(order, staff, reason)
    POSvc->>DB: BEGIN TRANSACTION + lockForUpdate(order)
    POSvc->>DB: Kiểm tra payment_status = paid và chưa tồn tại bản ghi refunds
    POSvc->>LoySvc: refundOrderPoints(order, staff)
    LoySvc->>DB: lockForUpdate(customer)
    Note right of LoySvc: pointsClawedBack = min(customer.points, order.points_earned)<br/>pointsShortfall = max(0, earned - pointsClawedBack)<br/>Không bao giờ để số dư điểm âm
    LoySvc->>DB: UPDATE customers (points, lifetime_points) + INSERT point_transactions (type = refund)
    POSvc->>POSvc: restoreVoucherIfAttached() (trả voucher về unused nếu chưa dùng lại)
    POSvc->>DB: INSERT refunds (amount, points_clawed_back, points_shortfall, refunded_by)
    POSvc->>DB: UPDATE orders (status = cancelled, payment_status = refunded, preparation_status = cancelled)
    POSvc->>POSvc: releaseTableIfNoActiveOrders()
    POSvc->>DB: COMMIT
    Ctrl-->>Staff: Trả kết quả hoàn tiền & cập nhật Kanban / Lịch sử
```
