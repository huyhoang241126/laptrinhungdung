# Coffee Shop QR POS & Loyalty

[![CI](https://github.com/huyhoang241126/laptrinhungdung/actions/workflows/ci.yml/badge.svg)](https://github.com/huyhoang241126/laptrinhungdung/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-%5E13-FF2D20?logo=laravel&logoColor=white)
![Expo](https://img.shields.io/badge/Expo_SDK-~58-000020?logo=expo&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Backend Tests](https://img.shields.io/badge/Backend_Tests-110_passing-2EA44F)
![Mobile Tests](https://img.shields.io/badge/Mobile_Tests-8_passing-2EA44F)
![License](https://img.shields.io/badge/License-MIT-blue)

Hệ thống quản lý quán cà phê môn **Lập trình ứng dụng** gồm **Web Quản trị, Bán tại quầy POS & Màn hình Pha chế gần thời gian thực (polling) (Laravel 13)**, **Mobile App Khách hàng (React Native / Expo SDK 58)** và **đóng gói Docker Compose**, hỗ trợ khép kín quy trình: **Khách hàng quét QR bàn (hoặc chọn Mang đi) đặt món trả trước (VietQR chuẩn Napas / Tiền mặt / Voucher 0đ) • Tùy chọn Size/Đường/Đá/Topping chốt snapshot • Tích điểm & Hạng thành viên Loyalty • Màn hình Kanban Pha chế gần thời gian thực (polling) & In Bill nhiệt 80mm / Tem dán ly 50x30mm**.

---

## Thông tin Nhóm (Đồ án môn Lập trình ứng dụng)

- **Lớp học phần:** `[Điền mã lớp]`
- **Giảng viên hướng dẫn:** `[Điền tên Giảng viên]`

| STT | Họ và tên | MSSV | Vai trò | Phân công chính |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `[Điền họ tên]` | `[Điền MSSV]` | Nhóm trưởng / Backend | Kiến trúc Laravel, Service Loyalty/VietQR, Docker |
| 2 | `[Điền họ tên]` | `[Điền MSSV]` | Frontend Web | Giao diện Admin, POS, Barista Kanban, In Bill/QR |
| 3 | `[Điền họ tên]` | `[Điền MSSV]` | Mobile App | Ứng dụng Expo / React Native, QR Scanner, Cart/Theme |

---

## Tài liệu Kỹ thuật & Thiết kế (`docs/`)

| Tài liệu | Nội dung chính |
| :--- | :--- |
| [docs/AUDIT.md](docs/AUDIT.md) | Báo cáo kiểm toán code, bảo mật, phân quyền và độ phủ test (Giai đoạn 0) |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Sơ đồ kiến trúc tổng thể giữa Mobile, Web Portal, Service Layer & Docker |
| [docs/ERD.md](docs/ERD.md) | Sơ đồ thực thể kết hợp (24 bảng từ 25 file migration) & quy ước `active_key` / snapshot |
| [docs/USE_CASES.md](docs/USE_CASES.md) | Sơ đồ Use Case theo 3 vai trò: Khách hàng, Pha chế/Thu ngân (`staff`), Quản trị (`admin`) |
| [docs/SEQUENCES.md](docs/SEQUENCES.md) | Sequence Diagram: (1) Đặt món VietQR + cộng điểm, (2) Hủy/hết hạn đơn, (3) Hoàn tiền |
| [docs/PERMISSIONS.md](docs/PERMISSIONS.md) | Ma trận phân quyền chi tiết cho toàn bộ route Web `/project/*` và API `/api/*` |
| [docs/openapi.yaml](docs/openapi.yaml) | Đặc tả OpenAPI 3 cho 20 endpoint Mobile (`GET /api/ping` và 19 route `/api/customer/*`) |
| [docs/TEST_CASES.md](docs/TEST_CASES.md) | Bảng kịch bản E2E thủ công & ánh xạ tên test tự động Backend/Mobile |
| [docs/legacy-sql/README.md](docs/legacy-sql/README.md) | Giải thích việc hợp nhất nguồn chuẩn DB sang migrations + seeders |

---

## Ảnh chụp Màn hình (Screenshots)

> Đặt ảnh chụp thực tế vào thư mục `docs/screenshots/` theo hướng dẫn tại [docs/screenshots/README.md](docs/screenshots/README.md).

| Mobile App (Khách hàng) | Web Quầy & Quản trị (Laravel Blade) |
| :---: | :---: |
| ![Mobile Đăng nhập & Server IP](docs/screenshots/mobile-login-server.png)<br/>*Cấu hình Dynamic-IP & Đăng nhập* | ![Web Dashboard](docs/screenshots/web-dashboard.png)<br/>*Dashboard KPI & Doanh thu 7 ngày* |
| ![Mobile Thực đơn & Tùy chọn](docs/screenshots/mobile-menu-options.png)<br/>*Thực đơn 50 món (7 danh mục) & Chọn Size/Topping* | ![Web POS tại quầy](docs/screenshots/web-pos-counter.png)<br/>*Bán tại quầy POS (`/project/pos`)* |
| ![Mobile Thanh toán VietQR](docs/screenshots/mobile-vietqr-payment.png)<br/>*VietQR tự điền số tiền & nội dung* | ![Web Pha chế Kanban](docs/screenshots/web-barista-kanban.png)<br/>*Kanban Pha chế gần thời gian thực (polling) (`/project/barista`)* |
| ![Mobile Đổi quà & Hạng](docs/screenshots/mobile-loyalty-rewards.png)<br/>*Hạng thành viên & Đổi Voucher* | ![Web Sơ đồ Bàn & Menu](docs/screenshots/web-tables-orders.png)<br/>*Sơ đồ Bàn QR & Xem món đang gọi* |

---

## 1. Công nghệ sử dụng (Tech Stack)

| Thành phần | Công nghệ |
| :--- | :--- |
| **Backend & Web Portal** | PHP `8.5` (kiểm chứng xanh trên CI & Docker `php:8.5-apache`; `composer.json` & `composer.lock` yêu cầu `>=8.4.1`), Laravel `^13.17`, Laravel Sanctum `^4.4`, Blade + Bootstrap 5 + Chart.js (cục bộ) |
| **Cơ sở dữ liệu** | MySQL `8.0` / MariaDB |
| **Mobile App (Khách hàng)** | React Native `0.88.1`, Expo SDK `~58.0` (Node LTS `^22.13 / ^24.3 / ^26.0`, khớp `node-version: 'lts/*'` trên CI), React `19.3`, React Navigation `^7`, Axios `^1.21`, Expo Camera, Expo SecureStore, AsyncStorage |
| **Thanh toán** | VietQR chuẩn Napas (`img.vietqr.io`) kèm số tiền & nội dung `COFFEE HD...`, Tiền mặt tại quầy |
| **Đóng gói & Build** | Docker Compose (`php:8.5-apache` + `mysql:8.0` + `artisan schedule:work`), EAS Build (`.apk` Android) |

---

## 2. Cấu trúc Thư mục Dự án

```text
laptrinhungdung/
├── backend-admin/                  # Laravel Backend API + Web Portal (/project/* & /menu)
│   ├── app/
│   │   ├── Console/                # Lệnh Scheduler (orders:expire-unpaid, loyalty:grant-birthday-vouchers)
│   │   ├── Http/Controllers/       # Admin/*, Api/Customer/*, Api/* (POS), PublicMenuController
│   │   ├── Http/Middleware/        # EnsureCustomerIsActive, EnsureCustomerPasswordChanged, EnsureAccountActive, EnsureWebStaffOrAdmin, EnsureIsAdmin
│   │   ├── Models/                 # Eloquent Models (SoftDeletes, AuditLog, OptionGroups, Loyalty...)
│   │   └── Services/               # LoyaltyService, PrepaidOrderService, ReportService, CustomerPasswordService, AuditLogService, VietQrService...
│   ├── database/
│   │   ├── migrations/             # 25 files migration (nguồn chuẩn schema DB)
│   │   ├── seed-images/products/   # 26 ảnh sản phẩm mẫu JPEG (600x600) cho 50 món
│   │   └── seeders/                # DatabaseSeeder, ProductOptionSeeder, SettingSeeder, MenuSuggestionSeeder
│   ├── public/js/vendor/           # Chart.js 4.4.1 cục bộ (chạy biểu đồ offline không cần CDN)
│   ├── resources/views/            # Giao diện Blade (admin/* và public/menu.blade.php)
│   ├── routes/                     # web.php (92 route /project/*), api.php (51 route /api/*), console.php
│   └── tests/                      # 21 file test (20 Feature + 1 Unit = 110 tests / 2.088 assertions)
├── mobile-app/                     # Ứng dụng Khách hàng (Expo / React Native)
│   ├── src/
│   │   ├── __tests__/              # 3 Jest unit test suites (CartContext, utils, api interceptor 428)
│   │   ├── context/                # AuthContext, CartContext, ThemeContext (Light/Dark)
│   │   ├── navigation/             # RootNavigator, MainTabs
│   │   ├── screens/                # 14 màn hình (ServerConfig, Login, Home, Menu, Cart, ChangePassword...)
│   │   ├── services/               # api.js (Dynamic-IP, interceptor 401/403/428), storage.js
│   │   └── utils/                  # Format tiền VND, xử lý lỗi API, ngày tháng
│   ├── app.json                    # Cấu hình quyền CAMERA, usesCleartextTraffic
│   └── eas.json                    # Cấu hình profile preview xuất file .apk
├── docker/                         # Dockerfile (PHP 8.5 Apache + GD/Exif) & entrypoint.sh
├── docs/                           # Tài liệu AUDIT, ERD, UML, OpenAPI, Screenshots, Legacy SQL
├── docker-compose.yml              # Khởi chạy đồng thời app (8000) + MySQL (3307) + Scheduler
├── CHANGELOG.md                    # Lịch sử phiên bản
├── LICENSE                         # Giấy phép MIT
└── HUONG_DAN_DEMO_VA_NOP_BAI.md    # Kịch bản demo 5 phút nghiệm thu & hướng dẫn nộp bài
```

---

## 3. Chức năng Chi tiết Theo Phân hệ

### 3.1. Mobile App Khách hàng (`mobile-app/`)

| Chức năng | Màn hình | Mô tả chi tiết |
| :--- | :--- | :--- |
| **Cấu hình Máy chủ Dynamic-IP** | `ServerConfigScreen` | Nhập IP LAN / HTTPS tunnel, chuẩn hóa URL (`normalizeServerUrl`), kiểm tra `GET /api/ping`, chip chọn nhanh `127.0.0.1:8000` và `10.0.2.2:8000`, lưu vào `AsyncStorage`. |
| **Đăng ký & Đăng nhập Thành viên** | `LoginScreen`, `RegisterScreen`, `ChangePasswordScreen` | Đăng nhập/đăng ký bằng SĐT & mật khẩu, lưu Bearer Token bằng `expo-secure-store` (fallback `AsyncStorage` trên Web), tự đăng xuất khi token hết hạn (`401`) hoặc tài khoản bị khóa; tự chuyển sang màn hình **Bắt buộc đổi mật khẩu** khi API trả HTTP `428`. |
| **Trang chủ Thành viên** | `HomeScreen` | Hiển thị điểm khả dụng, hạng (**Đồng / Bạc / Vàng**), thanh tiến độ lên hạng, số voucher sẵn dùng, nút **Quét QR tại bàn** và **Món Best-seller**. |
| **Quét QR Bàn & Mang đi** | `QrScannerScreen`, `MenuScreen` | Quét QR bàn (`COFFEE_QR\|...`) qua `expo-camera` hoặc chọn **Mang đi (`takeaway`)** không cần QR. |
| **Thực đơn & Tùy chọn món** | `MenuScreen` | Lọc danh mục, tìm kiếm, xem ảnh & mô tả; modal chọn Size, Đường/Đá, Topping (kiểm tra `min_select`/`max_select`), ghi chú cho Barista và tính đơn giá tạm tức thời. |
| **Giỏ hàng & Voucher** | `CartScreen` | Gộp dòng trùng món + bộ tùy chọn + ghi chú; áp dụng Voucher từ ví (`fixed`, `percent` có `max_discount`, `free_item`); chọn **VietQR** hoặc **Tiền mặt tại quầy**. |
| **Thanh toán & Theo dõi đơn** | `PaymentQrScreen`, `OrdersScreen`, `OrderDetailScreen` | Mã **VietQR chuẩn Napas** điền sẵn số tiền & nội dung `COFFEE HD...`, đếm ngược thời gian theo `expires_at` server, nút *"Tôi đã chuyển khoản"*, polling 4 giây 4 bước tiến trình, hủy đơn chưa thanh toán. |
| **Kho Voucher, Sổ điểm & Hồ sơ** | `RewardsScreen`, `PointHistoryScreen`, `ProfileScreen`, `ChangePasswordScreen` | Đổi điểm lấy Voucher; xem sổ cái điểm; cập nhật họ tên, ngày sinh; đổi mật khẩu chuyên biệt (thu hồi các thiết bị đăng nhập khác); đổi IP máy chủ; hỗ trợ giao diện **Sáng / Tối**. |

### 3.2. Web Pha chế / Thu ngân (`staff` & `admin`) & Trang Công khai

- **Menu công khai tại quầy (`/menu`):** Đồng bộ trực tiếp danh mục có món, giá, ảnh và trạng thái `Tạm hết` từ DB; gộp phụ phí Size/Topping theo danh mục khi giống nhau; hỗ trợ lọc nhanh trên web và chế độ **In thực đơn A4 / Xuất PDF** (luôn in đủ thực đơn kèm ảnh và nhãn `TẠM HẾT` rõ nét khi in đen trắng).
- **Bán tại quầy POS (`/project/pos`):** Lập đơn tại bàn hoặc mang đi bởi `staff`/`admin`, tìm khách thành viên theo SĐT, tự cấp `queue_number`, chống bấm đúp theo `client_request_id`, thu tiền mặt (tính tiền thừa) hoặc VietQR, mở in Bill 80mm & Tem 50x30mm.
- **Màn hình Kanban Pha chế gần thời gian thực (polling) (`/project/barista`):** Polling 5 giây `/project/barista/feed`, phát âm báo khi có đơn mới/khách báo CK, quản lý 4 cột (**Chờ thanh toán → Chờ pha chế → Đang pha chế → Hoàn tất**), xác nhận tiền, hủy đơn và hoàn tiền có modal xác nhận lý do.
- **In Bill Nhiệt 80mm & Tem Dán Ly 50x30mm:** `/project/orders/{id}/print` và `/project/orders/{id}/labels` giữ nguyên snapshot tùy chọn và ghi chú in đậm.
- **Sơ đồ Bàn, Mã QR & Xem món theo bàn (`/project/tables`):** In QR bàn (`/qr-print`, `/qr-print-all`), tái tạo QR chống spam (`/regenerate-qr`), nhấn nút **Xem món** hoặc thẻ bàn để xem món đang gọi & thời gian chờ theo phiên `occupied_at`, trả bàn trống (`/release`) và quản lý đặt bàn (`reservations`).

### 3.3. Web Quản trị Hệ thống (`admin` — `/project/*`)

- **Dashboard Tổng quan (`/project/dashboard`):** Thống kê doanh thu hôm nay, số đơn chờ pha chế/duyệt CK, tỷ lệ lấp đầy bàn, tổng quan thực đơn/thành viên, biểu đồ doanh thu 7 ngày qua (`Chart.js` cục bộ) và danh sách 8 đơn gần nhất.
- **Báo cáo Doanh thu Quản trị (`/project/reports` — chỉ `admin`, `staff` nhận `403`):**
  - Lọc theo khoảng ngày (tối đa `366` ngày), phương thức thanh toán (`VietQR / Tiền mặt / Voucher / Thẻ`) và loại đơn (`Tại bàn / Mang đi`); toàn bộ khung ngày/giờ quy đổi theo múi giờ **`Asia/Ho_Chi_Minh`** và truy vấn tổng hợp bằng SQL `GROUP BY` có chỉ mục tối ưu.
  - **Định nghĩa doanh thu thống nhất với Dashboard (`Order::scopeRevenueEligible`):** Chỉ tính đơn đã thanh toán (`payment_status = paid`) và không bị hủy (`status != cancelled`); loại trừ đơn chưa thanh toán (`unpaid`, `pending_verification`), đơn đã hủy (`cancelled`) và đơn đã hoàn tiền (`refunded`); tính theo tổng tiền snapshot đã lưu trên đơn (`final_amount`, `discount_amount`, `order_items.amount`), không tính lại theo giá thực đơn hiện tại.
  - Thống kê 4 KPI (tổng doanh thu, số đơn, giá trị đơn TB, tổng giảm giá/voucher), biểu đồ theo ngày/khung giờ/phương thức (dùng `public/js/vendor/chart.umd.min.js` chạy offline), bảng Top món bán chạy (giữ nguyên cả món đã xóa mềm `SoftDeletes`) và xuất **CSV UTF-8 kèm BOM** (chống CSV injection cho `=`, `+`, `-`, `@`, ghi nhật ký `audit_logs` khi xuất).
- **Nhật ký Thao tác Quản trị (`/project/audit-logs` — chỉ `admin`, chỉ đọc):** Lưu bất biến vào bảng `audit_logs` trong cùng `DB::transaction` cho các thao tác nhạy cảm: đổi giá món, sửa/xóa voucher, chỉnh điểm thủ công, hoàn tiền, khóa/mở khóa khách & nhân viên, cấp mật khẩu tạm, đổi cấu hình VietQR / bật tắt `auto_approve_demo` (tự động che số tài khoản, loại bỏ mật khẩu/token/hash) và xuất báo cáo CSV; hỗ trợ lọc theo khoảng ngày, hành động, người thực hiện và phân trang (không có chức năng sửa/xóa log).
- **Quản trị Thực đơn & Gợi ý tạo món (`/project/products`, `/project/suggestions/*`):** 50 món mẫu (7 danh mục) kèm ảnh JPEG 600×600, gợi ý tên/giá/size/topping lưu 1 transaction nguyên tử, upload ảnh chặn tuyệt đối `.svg` (kiểm tra bằng `getimagesize`), gạt nhanh `Còn hàng / Hết hàng`.
- **Quản trị Danh mục, Voucher, Khách hàng, Nhân sự & Đơn hàng:** CRUD đầy đủ, khóa/mở khóa tài khoản (tự thu hồi Sanctum token), **cấp mật khẩu tạm một lần cho khách hàng** (kèm cờ ép đổi mật khẩu & ghi `audit_logs`), điều chỉnh điểm có lý do ghi sổ cái, cấu hình hạng thành viên & VietQR (`/project/bank-settings`).
- **Thùng rác & Xóa mềm (`SoftDeletes`):** Áp dụng cho **Sản phẩm, Danh mục, Voucher, Khách hàng** kèm cột sinh ảo `active_key` và `withTrashed()` bảo toàn lịch sử hóa đơn/điểm.

---

## 4. Nghiệp vụ Cốt lõi & Tác vụ Tự động

- **Loyalty (`LoyaltyService`):** Mặc định `10.000đ = 1 điểm`, `1 điểm = 1.000đ`, giảm tối đa `50%` hóa đơn POS (`config/cafe.php`). 3 hạng **Đồng (`x1.0`) / Bạc (`x1.2`, từ 100 điểm) / Vàng (`x1.5`, từ 300 điểm)** xét theo `lifetime_points`. Mọi biến động điểm đi qua `DB::transaction` + `lockForUpdate()` + bảng `point_transactions`.
- **Bảo toàn giá & Hoàn tiền (`PrepaidOrderService`):** Server tự tính giá món + tùy chọn + voucher, bỏ qua giá client gửi; lưu snapshot trong `order_item_options`; hoàn tiền ghi bảng `refunds`, thu hồi điểm (không để số dư âm) và hoàn lại voucher vào ví.
- **Scheduler (`routes/console.php`):** `orders:expire-unpaid` (mỗi phút: tự hủy đơn `unpaid` quá hạn 10 phút VietQR / 60 phút tiền mặt và hoàn voucher) và `loyalty:grant-birthday-vouchers` (07:00 hằng ngày: tặng voucher sinh nhật tối đa 1 lần/năm).
- **Quy trình cấp mật khẩu tạm tại quầy (khi khách quên mật khẩu):**
  1. Khách hàng đến quầy cung cấp **Số điện thoại** đăng ký thành viên.
  2. Nhân viên/Quản trị viên **xác minh danh tính** khách hàng (đối chiếu họ tên, ngày sinh hoặc lịch sử đơn hàng gần nhất).
  3. Quản trị viên (`admin`) mở `/project/customers`, bấm **Cấp MK tạm** → hệ thống thu hồi toàn bộ phiên đăng nhập cũ của khách, đặt `must_change_password = true`, ghi `audit_logs` và hiển thị mật khẩu tạm **1 lần duy nhất**.
  4. Khách dùng mật khẩu tạm đăng nhập lại trên Mobile App → hệ thống chuyển thẳng sang màn hình **Bắt buộc đổi mật khẩu** (HTTP `428`) để khách đặt mật khẩu riêng trước khi sử dụng lại các tính năng đặt món/đổi quà.

---

## 5. Tài khoản Kiểm thử & Voucher Mẫu

| Phân hệ | Vai trò | Tài khoản | Mật khẩu | Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Web Admin** (`/project/login`) | Quản trị viên (`admin`) | `admin@coffee.test` | `Admin@123` | Toàn quyền quản trị hệ thống |
| **Web Pha chế** (`/project/login`) | Pha chế / Thu ngân (`staff`) | `staff1@coffee.test` | `Staff@123` | Vào thẳng `/project/barista`, dùng được `/project/pos`, `/project/tables` |
| **Web Pha chế** (`/project/login`) | Thu ngân 2 (`staff`) | `staff2@coffee.test` | `Staff@123` | Tài khoản nhân viên thứ hai |
| **Mobile App** | Khách hàng (Hạng Bạc) | `0912345678` | `123456` | Sẵn **120 điểm** |
| **Mobile App** | Khách hàng (Hạng Đồng) | `0901234567` | `123456` | Sẵn **50 điểm** |

4 Voucher mẫu: `GIAM15K` (`fixed`, 15 điểm), `GIAM25PT` (`percent` 25% tối đa 30k, 25 điểm), `FREE_CFSD` (`free_item` Cà phê sữa đá, 40 điểm), `FREE_TDCS` (`free_item` Trà đào cam sả, 50 điểm).

---

## 6. Hướng dẫn Cài đặt & Khởi chạy

### Cách 1: Chạy nhanh bằng Docker Compose (Khuyên dùng để demo)

> **Lưu ý về 2 file Docker Compose trong repo:**
> - **`docker-compose.yml` ở thư mục gốc (`laptrinhungdung/docker-compose.yml`):** Đây là **file chính dùng để demo & chấm bài** (khởi chạy đồng bộ Backend PHP 8.5 + Apache `:8000`, MySQL 8.0 `:3307`, tự migrate/seed DB + chạy Scheduler).
> - **`backend-admin/docker-compose.yml`:** Cấu hình triển khai **độc lập phần Backend** dùng MariaDB `10.11` và yêu cầu tự khai báo biến môi trường (`APP_KEY`, `DB_PASSWORD`...) — không dùng cho kịch bản demo full-stack mặc định.

Tại thư mục gốc dự án (`laptrinhungdung/`):

```bash
# Chạy demo ngay với 1 lệnh sau khi clone (tự build PHP-Apache :8000 + MySQL 8.0 :3307 -> migrate -> seed -> scheduler)
docker compose up -d --build

# Khi triển khai thật: sao chép .env.example ở gốc -> .env và đổi toàn bộ mật khẩu, APP_KEY, CAFE_SHOW_DEMO_LOGIN=false (đặt TRUSTED_PROXIES=* nếu chạy sau tunnel/reverse proxy)
cp .env.example .env

# Xem log khởi chạy & kiểm tra Scheduler
docker compose logs -f app
docker compose exec app php artisan schedule:list
```

- **Web Admin, POS & Pha chế:** `http://127.0.0.1:8000/project/login`
- **Bản Menu tại quầy (Xem / In A4):** `http://127.0.0.1:8000/menu`
- **API Ping:** `http://127.0.0.1:8000/api/ping`

### Cách 2: Chạy trực tiếp trên máy Local

```bash
# 1) Backend Laravel
cd backend-admin
composer install
cp .env.example .env          # Chỉnh DB_* phù hợp MySQL/MariaDB local
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000

# 2) Mobile App Expo (terminal khác)
cd mobile-app
npm install
cp .env.example .env          # Đặt EXPO_PUBLIC_API_URL=http://<IP_LAN>:8000/api
npx expo start -c
```

### Build file `.apk` Android (EAS Build)

`mobile-app/app.config.js` điều khiển cấu hình theo biến `APP_VARIANT` (khai báo sẵn trong `mobile-app/eas.json`):
- Profile **`preview`** (`APP_VARIANT=preview`, `EXPO_PUBLIC_SHOW_DEMO_LOGIN=true`): giữ `usesCleartextTraffic: true` để `.apk` demo kết nối trực tiếp HTTP IP LAN (`http://192.168.x.x:8000`) và hiện nút điền nhanh tài khoản mẫu.
- Profile **`production`** (`APP_VARIANT=production`, `EXPO_PUBLIC_SHOW_DEMO_LOGIN=false`): tắt `usesCleartextTraffic` (bắt buộc HTTPS) và ẩn nút điền nhanh tài khoản mẫu.

```bash
cd mobile-app
npx eas-cli@latest login
npx eas build -p android --profile preview
```

---

## 7. Kiểm thử Tự động & CI

```bash
# Kiểm thử toàn bộ Backend trên MySQL 8 (110 tests / 2.088 assertions)
cd backend-admin
php artisan test

# Kiểm tra ESLint và Unit Test Jest cho Mobile App (3 suites / 8 tests)
cd mobile-app
npm run lint
npm test -- --watchAll=false
```

- **GitHub Actions CI ([.github/workflows/ci.yml](.github/workflows/ci.yml)):** Tự động chạy khi `push` hoặc `pull_request` vào `main`, gồm 2 job: `backend` (PHP 8.5 + MySQL 8.0 service có healthcheck + Composer cache) và `mobile` (Node.js LTS + `npm ci` + `npm run lint` + `npm test`). Chi tiết kịch bản kiểm thử thủ công & ánh xạ xem tại [docs/TEST_CASES.md](docs/TEST_CASES.md).

---

## 8. Hạn chế đã biết & Hướng phát triển

Các giới hạn kỹ thuật hiện tại (xem chi tiết trong [docs/AUDIT.md](docs/AUDIT.md)):
- **Bảo mật, vận hành, báo cáo & kiểm toán (đã xử lý ở Giai đoạn 2, 3.1, 3.4 & 3.5):** Đã gắn `throttle` cho auth/change-password/orders/redeem/confirm-transfer, đặt `SANCTUM_EXPIRATION=10080` (7 ngày), thêm `Idempotency-Key` cho `POST /api/customer/orders` & `redeem`, tách `APP_VARIANT` (`preview` vs `production`) cho `usesCleartextTraffic`, ẩn/hiện tài khoản demo qua biến cấu hình, hiển thị cảnh báo toàn Web Portal khi bật `auto_approve_demo`, hoàn thiện đổi mật khẩu (thu hồi token thiết bị khác) + admin cấp mật khẩu tạm một lần, xây dựng trang Báo cáo Quản trị `/project/reports` (Chart.js offline, xuất CSV UTF-8 BOM chống injection), và hoàn thiện nhật ký hệ thống `/project/audit-logs` bất biến cho 9 nhóm thao tác nhạy cảm (không lộ mật khẩu/token/hash, che số tài khoản).
- **Hạn chế thiết kế hiện tại:**
  - `Idempotency-Key` trên ứng dụng Mobile chỉ lưu trong bộ nhớ phiên chạy hiện tại nên sẽ mất khi ứng dụng bị tắt giữa chừng.
  - Quên mật khẩu áp dụng phương án quản trị viên cấp mật khẩu tạm một lần tại quầy (`/project/customers`, chưa tích hợp gửi OTP SMS/Email tự động).
  - Xuất báo cáo sử dụng chuẩn CSV UTF-8 có BOM (mở trực tiếp trong Excel) thay vì sinh file `.xlsx` nhị phân nhằm giữ Backend nhẹ, không cài thêm dependency nặng (`phpoffice/phpspreadsheet`).
- **Tính năng mở rộng tùy chọn / tiếp theo (Giai đoạn 3.2, 3.3, 3.6):** Chưa có Push Notification (`expo-notifications`), đặt bàn từ Mobile App, và webhook đối soát chuyển khoản tự động (SePay/Casso/payOS).
- **Kiểm thử tự động & CI (đã xử lý ở Giai đoạn 4):** Đã cấu hình `jest-expo` + `@testing-library/react-native` cho `mobile-app` (test `CartContext`, `normalizeServerUrl`, `formatVnd`, `generateIdempotencyKey`, interceptor `428`), thiết lập GitHub Actions `.github/workflows/ci.yml` chạy Backend (PHP 8.5 + MySQL 8.0) & Mobile (`lint` + `jest`), và bổ sung bảng kiểm thử thủ công tại [docs/TEST_CASES.md](docs/TEST_CASES.md). Kịch bản E2E Mobile kiểm thử bằng tay theo bảng test case (không chạy Maestro tự động trên CI).

## Giấy phép

Phát hành theo giấy phép [MIT](LICENSE).
