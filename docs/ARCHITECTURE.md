# Kiến trúc Hệ thống — Coffee Shop QR POS & Loyalty

## 1. Sơ đồ Kiến trúc tổng thể

```mermaid
flowchart TB
    subgraph Clients["Tầng Ứng dụng Khách & Nhân sự"]
        Mobile["Mobile App Khách hàng<br/>React Native / Expo SDK 58<br/>(Auth, Cart, Theme Context, SecureStore)"]
        WebPortal["Web Portal Quản trị & Quầy<br/>Blade + Bootstrap 5 + Chart.js<br/>(/project/* & /menu)"]
    end

    subgraph Backend["Tầng Backend Laravel 13 (PHP 8.5 / composer.json ^8.4.1, Apache)"]
        Routes["Router<br/>routes/api.php | routes/web.php | routes/console.php"]
        MW["Middleware Bảo mật & Phân quyền<br/>auth:sanctum | customer.active | customer.password_changed (428) | active | web.staff | admin.only"]
        Ctrl["Controllers & Form Requests & Resources<br/>Api/Customer/* | Api/* | Admin/* | PublicMenuController"]

        subgraph Services["Tầng Nghiệp vụ (Services)"]
            Prepaid["PrepaidOrderService<br/>Tính giá server, VietQR/Cash, POS, Hủy & Hoàn tiền"]
            Loyalty["LoyaltyService<br/>applyPointDelta, Hạng Đồng/Bạc/Vàng, Voucher, Sinh nhật"]
            OptSvc["ProductOptionService<br/>Validate min/max & Snapshot tùy chọn"]
            VQrSvc["VietQrService<br/>Tạo URL QR chuẩn Napas"]
            OrderSvc["OrderService<br/>POS mở bàn, gộp món, nhận bàn đặt"]
            SugSvc["MenuSuggestionService<br/>Gợi ý món, size & topping"]
            ReportSvc["ReportService<br/>Thống kê doanh thu, Top món, xuất CSV an toàn"]
            PwdSvc["CustomerPasswordService<br/>Đổi mật khẩu, thu hồi token & cấp mật khẩu tạm"]
            AuditSvc["AuditLogService<br/>Ghi nhật ký thao tác nhạy cảm (ẩn dữ liệu mật)"]
            IdempSvc["IdempotencyService<br/>Khóa & phản hồi Idempotency-Key cho Mobile API"]
        end

        Sched["Laravel Scheduler<br/>orders:expire-unpaid (1m)<br/>loyalty:grant-birthday-vouchers (07:00)<br/>idempotency:prune (03:00)"]
    end

    subgraph Infra["Hạ tầng & Dịch vụ ngoài (Docker Compose)"]
        DB[("MySQL 8.0<br/>coffee_dbdata (:3307)<br/>DB::transaction + lockForUpdate")]
        Storage[("Public Storage<br/>coffee_storage<br/>Ảnh sản phẩm JPEG")]
        VietQR["VietQR Image API<br/>img.vietqr.io"]
    end

    Mobile -->|"HTTPS/HTTP REST JSON + Bearer Token"| Routes
    WebPortal -->|"Session Cookie + CSRF / AJAX JSON"| Routes
    Routes --> MW --> Ctrl --> Services
    Sched --> Prepaid
    Sched --> Loyalty
    Services --> DB
    Ctrl --> Storage
    Mobile -.->|"Tải ảnh sản phẩm"| Storage
    VQrSvc -.->|"Sinh URL mã QR"| VietQR
    Mobile -.->|"Hiển thị mã QR chuyển khoản"| VietQR
```

## 2. Phân lớp & nguyên tắc thiết kế

1. **Client (`mobile-app/` & Blade Views):** Chỉ đảm nhiệm hiển thị, lưu trữ phiên cục bộ (`expo-secure-store`, `AsyncStorage`), tính tạm xem trước giỏ hàng; tuyệt đối không tin cậy giá tiền, điểm hay trạng thái thanh toán từ client.
2. **Controllers & Form Requests (`app/Http/`):** Chuẩn hóa đầu vào, kiểm tra quyền sở hữu tài nguyên và chuyển toàn bộ nghiệp vụ phức tạp xuống Service Layer.
3. **Service Layer (`app/Services/`):** Đảm bảo tính nguyên tử qua `DB::transaction()` và khóa bi quan `lockForUpdate()` cho các luồng tạo đơn, xác nhận tiền, hoàn tiền, đổi voucher và biến động điểm tích lũy.
4. **Đóng gói Docker (`docker-compose.yml`, `docker/Dockerfile`, `docker/entrypoint.sh`):** Khởi chạy đồng bộ container `app` (PHP 8.5 Apache + `artisan schedule:work` trên cổng `8000`) và `db` (MySQL 8.0 trên cổng `3307`), tự động migrate, seed và chép ảnh mẫu từ DB trống.
