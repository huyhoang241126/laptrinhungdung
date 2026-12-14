# Dàn ý Báo cáo Đồ án — Coffee Shop QR POS & Loyalty (v1.0.0)

Tài liệu này là khung sườn chi tiết để nhóm biên soạn báo cáo nộp môn **Lập trình ứng dụng**. Mỗi chương ghi rõ **tài liệu nguồn trong repo** để trích xuất sơ đồ/bảng biểu chính xác theo code thực tế.

> **Quy ước điền báo cáo:** Mọi phần đánh dấu **`TODO(nhóm)`** là dữ liệu thực tế hoặc nội dung cá nhân hóa của nhóm (thành viên, MSSV, phân công, ảnh chụp thực tế, kết quả test thủ công trên thiết bị). Tuyệt đối không tự bịa số liệu hoặc kết quả chưa thực hiện.

---

## Trang bìa & Thông tin chung

- **Tên đề tài:** Hệ thống Quản lý Quán Cà phê — Gọi món QR, Thanh toán VietQR, Pha chế gần thời gian thực (polling) & Tích điểm Loyalty
- **TODO(nhóm):** Điền tên Trường / Khoa / Bộ môn, Mã lớp học phần, Tên Giảng viên hướng dẫn, Danh sách Họ và tên + MSSV các thành viên, Học kỳ / Năm học.

---

## Chương 1. Giới thiệu Đề tài

### 1.1. Đặt vấn đề & Bối cảnh thực tế
- Nêu bất cập của quy trình gọi món truyền thống tại quán cà phê (tắc đơn giờ cao điểm, nhầm size/đường/đá/topping, đối soát chuyển khoản thủ công dễ sai sót, khó tích điểm giữ chân khách).
- **Nguồn tham khảo:** [README.md](../README.md) (phần mô tả tổng quan & Mục 3).

### 1.2. Mục tiêu & Phạm vi hệ thống
- Khép kín vòng đời đơn hàng: Mobile Khách hàng (Expo SDK 58) ↔ Backend & Web Portal (Laravel 13) ↔ CSDL MySQL 8.0 ↔ Docker Compose.
- **Lưu ý phạm vi:** Nêu rõ trạng thái cập nhật đơn hàng là **gần thời gian thực (polling 4 giây trên Mobile / 5 giây trên Kanban Web)**, hỗ trợ Android APK (iOS chưa build phát hành).
- **Nguồn tham khảo:** [README.md](../README.md), [HUONG_DAN_DEMO_VA_NOP_BAI.md](../HUONG_DAN_DEMO_VA_NOP_BAI.md).

---

## Chương 2. Phân tích Yêu cầu

### 2.1. Tác nhân & Sơ đồ Use Case tổng quát
- 3 tác nhân chính: **Khách hàng (`customer`)**, **Pha chế / Thu ngân (`staff`)**, **Quản trị viên (`admin`)**.
- **Nguồn lấy sơ đồ Mermaid & đặc tả:** [docs/USE_CASES.md](USE_CASES.md).

### 2.2. Yêu cầu chức năng theo phân hệ
- Mobile App (14 màn hình): cấu hình Dynamic-IP, đăng nhập/đăng ký, đổi/bắt buộc đổi MK (`428`), quét QR bàn/mang đi, tùy chọn động, giỏ hàng + voucher, VietQR/tiền mặt, theo dõi đơn, đổi điểm/lịch sử điểm.
- Web Staff/Admin: POS tại quầy, Kanban pha chế, in bill 80mm / tem 50x30mm, sơ đồ bàn & modal xem món theo `occupied_at`, menu công khai `/menu`.
- Web Admin: Dashboard KPI, Báo cáo doanh thu `/project/reports` (Chart.js offline + CSV UTF-8 BOM), Nhật ký hệ thống `/project/audit-logs`, quản trị CRUD + Thùng rác `SoftDeletes`, cấp MK tạm, cấu hình VietQR.
- **Nguồn tham khảo:** [README.md](../README.md) (Mục 3), [docs/AUDIT.md](AUDIT.md) (Mục a).

### 2.3. Yêu cầu phi chức năng & Ma trận phân quyền
- Bảo mật: Bearer token Sanctum (hạn 7 ngày), throttle login/register/change-password/orders/redeem/confirm-transfer, `Idempotency-Key` chống gửi trùng, khóa dòng `lockForUpdate()`, server tự tính giá & snapshot tùy chọn.
- **Nguồn lấy bảng phân quyền (Web `/project/*` & API `/api/*`):** [docs/PERMISSIONS.md](PERMISSIONS.md).

---

## Chương 3. Thiết kế Hệ thống

### 3.1. Kiến trúc tổng thể (Architecture)
- Mô hình 3 lớp Client (Mobile React Native + Web Blade/Bootstrap 5) ↔ Laravel 13 API/Web/Services/Middleware/Scheduler ↔ MySQL 8.0 trong Docker Compose.
- **Nguồn lấy sơ đồ Mermaid:** [docs/ARCHITECTURE.md](ARCHITECTURE.md).

### 3.2. Thiết kế Cơ sở dữ liệu (ERD)
- **Số liệu chuẩn:** `24` bảng từ `25` file migration (`backend-admin/database/migrations/`).
- Giải thích kỹ thuật: `SoftDeletes` + cột sinh ảo `active_key` chống kẹt `UNIQUE` khi xóa mềm, snapshot tùy chọn trong `order_item_options`, sổ cái `point_transactions`, `refunds`, `customer_idempotency_keys`, `audit_logs`.
- **Nguồn lấy sơ đồ Mermaid ERD & danh sách bảng:** [docs/ERD.md](ERD.md).

### 3.3. Thiết kế Luồng nghiệp vụ chính (Sequence Diagrams)
- 3 luồng chuẩn hóa bằng Mermaid:
  1. Đặt món + Thanh toán VietQR + Xác nhận tiền + Cộng điểm Loyalty
  2. Hủy đơn / Tự động hết hạn đơn (`orders:expire-unpaid`) & hoàn voucher
  3. Hoàn tiền đơn đã thanh toán (trừ điểm không âm + hoàn voucher + ghi `audit_logs`)
- **Nguồn lấy sơ đồ Mermaid:** [docs/SEQUENCES.md](SEQUENCES.md).

### 3.4. Thiết kế API (RESTful OpenAPI 3)
- Tổng hợp **20 endpoint Mobile** (`GET /api/ping` + `19` route `/api/customer/*`), bao gồm mã HTTP đặc biệt (`428 password_change_required`, `422`, `401`).
- **Nguồn tham khảo:** [docs/openapi.yaml](openapi.yaml) (có thể import Swagger UI / Redoc để xuất bảng mô tả).

---

## Chương 4. Cài đặt & Triển khai

### 4.1. Môi trường & Công nghệ sử dụng
- Backend PHP `8.5` (khai báo Composer `^8.4.1`), Laravel `^13.17`, MySQL `8.0`; Mobile Expo SDK `~58`, React Native `0.88.1`, Node LTS; Docker Compose (`docker-compose.yml` ở gốc dùng để demo; ghi chú phân biệt với `backend-admin/docker-compose.yml`).
- **Nguồn tham khảo:** [README.md](../README.md) (Mục 1 & Mục 6), [docker-compose.yml](../docker-compose.yml).

### 4.2. Cài đặt Backend (Service Layer & Bảo mật)
- `PrepaidOrderService`, `LoyaltyService`, `ProductOptionService`, `ReportService`, `CustomerPasswordService`, `AuditLogService`, `IdempotencyService`, `VietQrService`.
- Scheduler (`routes/console.php`): `orders:expire-unpaid`, `loyalty:grant-birthday-vouchers`, `idempotency:prune`.
- **Nguồn tham khảo:** [docs/ARCHITECTURE.md](ARCHITECTURE.md), [CHANGELOG.md](../CHANGELOG.md).

### 4.3. Cài đặt Mobile App & Đóng gói `.apk`
- `AuthContext`, `CartContext`, `ThemeContext` (Light/Dark), `api.js` (Dynamic-IP + xử lý `401`/`403`/`428`), `idempotency.js`, cấu hình `APP_VARIANT` (`preview` vs `production`) trong `app.config.js` & `eas.json`.
- **Nguồn tham khảo:** [README.md](../README.md) (Mục 3.1 & Mục 6), [docs/BUILD_APK.md](BUILD_APK.md).

---

## Chương 5. Kiểm thử Hệ thống

### 5.1. Kiểm thử Tự động (Backend PHPUnit & Mobile Jest + ESLint)
- **Backend:** `21` file test (`20` Feature + `1` Unit) — **`110` tests / `2.088` assertions** chạy trên MySQL 8.0 (`php artisan test`).
- **Mobile:** `npm run lint` (ESLint) và `3` Jest test suites / **`8` tests** (`CartContext`, `utils`, `apiInterceptor` 428).
- **CI Pipeline:** GitHub Actions ([.github/workflows/ci.yml](../.github/workflows/ci.yml)) tự động kiểm tra 2 job `backend` & `mobile` trên mỗi push/PR nhánh `main`.
- **Nguồn tham khảo:** [docs/TEST_CASES.md](TEST_CASES.md) (phần ánh xạ tên test tự động).
- **TODO(nhóm):** Chụp ảnh màn hình kết quả GitHub Actions xanh trên repo GitHub (sau khi push nhánh `main`) và ghi rõ ngày chạy kiểm thử cuối.

### 5.2. Kiểm thử Chức năng Thủ công (E2E)
- Sử dụng nguyên bảng kịch bản test case trong [docs/TEST_CASES.md](TEST_CASES.md).
- **TODO(nhóm):** Thực hiện chạy tay từng test case trên bản Docker + `.apk` thật, điền đầy đủ 3 cột còn trống trong `docs/TEST_CASES.md`: **Kết quả thực tế**, **Người test**, **Ngày**.

---

## Chương 6. Kết quả Đạt được & Minh họa Giao diện

- Tổng hợp kết quả đạt được đối chiếu với mục tiêu đề ra ở Chương 1.
- **Minh họa giao diện thực tế (11 ảnh):**
  - **Nguồn danh sách ảnh chuẩn:** [docs/screenshots/README.md](screenshots/README.md).
  - **TODO(nhóm):** Chụp đủ 11 ảnh màn hình (4 ảnh Mobile + 7 ảnh Web) đặt vào `docs/screenshots/`, kiểm tra hiển thị trong `README.md` và chèn vào báo cáo kèm chú thích.
- **Sản phẩm đóng gói phát hành (`v1.0.0`):**
  - **TODO(nhóm):** Ghi phiên bản APK build từ EAS (`preview`), link GitHub Release `v1.0.0` và ghi chú cấu hình máy dùng để demo ([docs/BUILD_APK.md](BUILD_APK.md)).

---

## Chương 7. Hạn chế đã biết & Hướng phát triển

### 7.1. Hạn chế hiện tại
- Trình bày trung thực các giới hạn kỹ thuật đang mở & thiết kế đã chọn:
  - `Idempotency-Key` Mobile chỉ giữ trong bộ nhớ phiên chạy hiện tại.
  - Quên mật khẩu theo mô hình admin cấp mật khẩu tạm tại quầy (chưa có OTP SMS/Email).
  - Xuất báo cáo dạng CSV UTF-8 BOM (không cài thư viện `.xlsx` nặng).
  - Điểm kiểm toán còn mở ở mức Trung bình/Thấp: `M6` (tài khoản seed mặc định phục vụ demo) và `L3` (một số file phụ trợ chưa dọn dẹp).
  - Bản phát hành di động hiện hỗ trợ **Android (`.apk`)**, iOS chưa build phát hành.
- **Nguồn tham khảo:** [README.md](../README.md) (Mục 8), [docs/AUDIT.md](AUDIT.md) (Mục e).

### 7.2. Hướng phát triển tiếp theo
- Tích hợp Push Notification từ server qua `expo-notifications` (cần Development Build).
- Bổ sung đặt bàn từ Mobile App dùng lại bảng `reservations`.
- Tích hợp Webhook đối soát chuyển khoản ngân hàng tự động (SePay / Casso / payOS) song song nút duyệt thủ công.
- Nâng cấp Kanban Web sang WebSocket (`Laravel Reverb`) giữ polling làm dự phòng.
- **Nguồn tham khảo:** [README.md](../README.md) (Mục 8).

---

## Chương 8. Phân công Công việc & Đánh giá Thành viên

- **TODO(nhóm):** Điền bảng phân công chi tiết khớp với mục **Thông tin Nhóm** trong `README.md`:
  - STT, Họ và tên, MSSV, Vai trò, Danh sách module/tài liệu đã phụ trách thực tế, Tỷ lệ hoàn thành (`%`), Đánh giá lẫn nhau giữa các thành viên.

---

## Phụ lục & Tài liệu tham khảo

- Link repository GitHub: `https://github.com/huyhoang241126/laptrinhungdung`
- Link tài liệu thiết kế nội bộ: [docs/AUDIT.md](AUDIT.md), [docs/ERD.md](ERD.md), [docs/USE_CASES.md](USE_CASES.md), [docs/SEQUENCES.md](SEQUENCES.md), [docs/PERMISSIONS.md](PERMISSIONS.md), [docs/openapi.yaml](openapi.yaml), [docs/TEST_CASES.md](TEST_CASES.md).
- **TODO(nhóm):** Bổ sung danh mục tài liệu tham khảo chuẩn (Laravel 13 Docs, Expo SDK 58 Docs, VietQR Napas Spec...) theo quy định trình bày của Khoa/Trường.
