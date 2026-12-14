# Hệ thống Quản lý Quán Cà phê v2 — Coffee Shop QR POS & Loyalty

Giải pháp quản lý quán cà phê toàn diện gồm **Web Quản trị & Pha chế Real-time (Laravel 13)**, **Mobile App Khách hàng (React Native / Expo)** và **Đóng gói Docker Compose**, hỗ trợ quy trình **Khách hàng quét QR đặt món trả trước (VietQR / Tiền mặt tại quầy) • Tùy chỉnh Size/Đường/Đá/Topping • Tích điểm & Hạng thành viên Loyalty • Màn hình Kanban Pha chế Real-time & In Bill nhiệt 80mm / Tem dán ly 50x30mm**.

---

## 1. Công nghệ sử dụng (Tech Stack)

| Thành phần | Công nghệ |
| :--- | :--- |
| **Backend & Web Portal** | PHP `^8.3`, Laravel `^13.17`, Laravel Sanctum `^4.4`, Blade + Bootstrap 5 |
| **Cơ sở dữ liệu** | MySQL `8.0` / MariaDB |
| **Mobile App (Khách hàng)** | React Native `0.88.1`, Expo SDK `~58.0`, React `19.3`, React Navigation `^7`, Axios `^1.21`, Expo Camera, Expo SecureStore, AsyncStorage |
| **Thanh toán** | VietQR chuẩn Napas (tự sinh mã QR kèm số tiền & nội dung chuyển khoản) và Tiền mặt tại quầy |
| **Đóng gói & Build** | Docker Compose (`php:8.5-apache` + `mysql:8.0` + `artisan schedule:work`), EAS Build (`.apk` Android) |

---

## 2. Cấu trúc Thư mục Dự án

```text
laptrinhungdung/
├── backend-admin/                  # Laravel Backend API + Web Admin & Barista Portal
│   ├── app/
│   │   ├── Console/                # Lệnh Scheduler (tự hủy đơn quá hạn, tặng voucher sinh nhật)
│   │   ├── Http/Controllers/
│   │   │   ├── Admin/              # Controller Web Portal (/project/*)
│   │   │   └── Api/                # REST API cho Mobile App (/api/customer/*) & POS (/api/*)
│   │   ├── Models/                 # Eloquent Models (hỗ trợ SoftDeletes, OptionGroups, Loyalty...)
│   │   └── Services/               # Nghiệp vụ cốt lõi (LoyaltyService, PrepaidOrderService, VietQrService...)
│   ├── database/
│   │   ├── migrations/             # Schema DB & chỉ mục active_key cho SoftDeletes
│   │   ├── seed-images/products/   # 15 ảnh sản phẩm mẫu định dạng JPEG (600x600)
│   │   └── seeders/                # DatabaseSeeder, ProductOptionSeeder, SettingSeeder, MenuSuggestionSeeder
│   ├── docs/                       # Tài liệu DEPLOY.md, api-routes.txt, nguon-anh.md, Postman
│   ├── resources/views/admin/      # Giao diện Blade (Dashboard, Barista Kanban, In Bill 80mm, Tem 50x30mm...)
│   └── routes/                     # web.php, api.php, console.php
├── mobile-app/                     # Ứng dụng Khách hàng (Expo / React Native)
│   ├── src/
│   │   ├── context/                # AuthContext, CartContext, ThemeContext (Light/Dark)
│   │   ├── navigation/             # RootNavigator, MainTabs
│   │   ├── screens/                # 13 màn hình (ServerConfig, Login, Home, Menu, Cart, PaymentQr...)
│   │   ├── services/               # api.js (Dynamic-IP, interceptor 401/403), storage.js
│   │   └── utils/                  # Format tiền VND, xử lý lỗi API
│   ├── app.json                    # Cấu hình quyền CAMERA, usesCleartextTraffic: true
│   └── eas.json                    # Cấu hình profile preview xuất file .apk
├── docker/                         # Dockerfile (PHP 8.5 Apache + GD/Exif) & entrypoint.sh
├── docker-compose.yml              # Khởi chạy đồng thời app (8000) + MySQL (3307) + Scheduler
├── ltapp*.sql                      # File dump SQL khởi tạo / tham khảo
└── HUONG_DAN_DEMO_VA_NOP_BAI.md    # Kịch bản demo nghiệm thu & hướng dẫn nộp bài
```

---

## 3. Chức năng Chi tiết Theo Phân hệ

### 3.1. Mobile App Khách hàng (`mobile-app/`)

| Chức năng | Màn hình | Mô tả chi tiết |
| :--- | :--- | :--- |
| **Cấu hình Máy chủ Dynamic-IP** | `ServerConfigScreen` | Cho phép nhập trực tiếp IP LAN / tên miền tunnel HTTPS, tự chuẩn hóa URL (`normalizeServerUrl`), kiểm tra kết nối `GET /api/ping`, có nút chọn nhanh `127.0.0.1:8000` và `10.0.2.2:8000`, lưu bền vững vào `AsyncStorage` (`@coffee/server_url`). |
| **Đăng ký & Đăng nhập Thành viên** | `LoginScreen`, `RegisterScreen` | Đăng nhập/đăng ký bằng SĐT & mật khẩu (có nút điền nhanh tài khoản kiểm thử), lưu Bearer Token an toàn bằng `expo-secure-store` (fallback `AsyncStorage` trên Web), tự đăng xuất khi token hết hạn hoặc tài khoản bị khóa. |
| **Trang chủ Thành viên** | `HomeScreen` | Hiển thị thẻ thành viên gồm điểm khả dụng, hạng hiện tại (**Đồng / Bạc / Vàng**), thanh tiến độ lên hạng tiếp theo, số voucher sẵn dùng, nút **Quét mã QR tại bàn**, lối tắt nhanh và danh sách ngang **Món Best-seller**. |
| **Quét QR Bàn & Chế độ Mang đi** | `QrScannerScreen`, `MenuScreen` | Quét mã QR tại bàn (`COFFEE_QR\|...`) qua `expo-camera` để xác thực bàn (`GET /api/customer/tables/verify-qr`) hoặc chọn bàn nhanh; hỗ trợ chuyển đổi linh hoạt giữa **Tại bàn (`dine_in`)** và **Mang đi (`takeaway`)** không cần quét QR. |
| **Thực đơn & Tùy chọn món** | `MenuScreen` | Lọc theo danh mục, tìm kiếm theo từ khóa, xem ảnh sản phẩm JPEG & mô tả ngắn. Modal chọn món hiển thị ảnh, mô tả, nhóm tùy chọn động theo từng món (Size, Mức đường / Độ ngọt, Mức đá, Topping có giới hạn `min_select`/`max_select`), ghi chú riêng cho Barista và tự tính đơn giá realtime. |
| **Giỏ hàng & Áp dụng Voucher** | `CartScreen` | Tự động gộp dòng khi trùng món + trùng bộ tùy chọn + trùng ghi chú; kiểm tra & áp dụng Voucher từ ví (`fixed`, `percent` có trần `max_discount`, `free_item` tự thêm ly tặng 0đ hoặc trừ giá gốc nếu khách chọn nâng Size/Topping); chọn phương thức **VietQR** hoặc **Tiền mặt tại quầy**. |
| **Thanh toán VietQR & Theo dõi đơn** | `PaymentQrScreen`, `OrdersScreen`, `OrderDetailScreen` | Hiển thị mã **VietQR chuẩn Napas** điền sẵn số tiền & nội dung `COFFEE HD...` (hỗ trợ nút sao chép nhanh), đồng hồ đếm ngược thời gian hết hạn đơn, nút **"Tôi đã chuyển khoản"**, tự động polling trạng thái thanh toán & tiến trình pha chế 4 bước (`Chờ thanh toán` → `Chờ pha chế` → `Đang pha chế` → `Hoàn tất`), hỗ trợ hủy đơn khi chưa thanh toán. |
| **Kho Voucher, Lịch sử Điểm & Cá nhân** | `RewardsScreen`, `PointHistoryScreen`, `ProfileScreen` | Đổi điểm tích lũy lấy Voucher vào ví; xem chi tiết sổ cái biến động điểm (`earn`, `redeem`, `refund`, `admin_adjust`, `expire`); cập nhật họ tên & ngày sinh (để nhận voucher sinh nhật); đổi IP máy chủ và bật/tắt chế độ **Sáng / Tối** (`ThemeContext`). |

---

### 3.2. Web Pha chế / Thu ngân (`staff` & `admin` — `/project/pos`, `/project/barista`, `/project/tables`)

- **Bán tại quầy POS (`/project/pos`):**
  - Tạo đơn trực tiếp tại quầy bởi nhân viên hoặc quản trị viên (chọn món + tùy chọn Size/Đường/Đá/Topping + ghi chú, lọc theo danh mục & tìm kiếm món).
  - Chọn hình thức **Tại bàn** hoặc **Mang đi** (tự cấp số thứ tự `queue_number` cho cả hai), tìm & gắn khách thành viên theo SĐT để tích điểm, server tự tính giá & chống bấm đúp theo `client_request_id`.
  - Thanh toán **Tiền mặt** (tính tiền thối, vào thẳng cột *Chờ pha chế*) hoặc **VietQR** (hiển thị QR thanh toán, vào cột *Chờ thu tiền* hoặc xác nhận nhận tiền ngay), hỗ trợ mở in **Bill 80mm** và **Tem ly 50x30mm**.
- **Bản Menu đặt tại quầy (`/menu` — công khai, không cần đăng nhập):**
  - Tự động đồng bộ danh sách danh mục có món, giá, ảnh và trạng thái **Tạm hết** trực tiếp từ cơ sở dữ liệu; chỉ gộp khung phụ phí Size/Topping theo danh mục khi các món dùng chung giống nhau, phần khác biệt hiển thị ngay dưới từng món.
  - Hỗ trợ tìm kiếm/lọc nhanh trên màn hình tại quầy và chế độ **In thực đơn A4 / Xuất PDF** (luôn in đủ toàn bộ món kèm ảnh và nhãn `Tạm hết` rõ nét cả khi in đen trắng). Có nút mở nhanh ngay trên `/project/pos` và `/project/products`.
- **Màn hình Kanban Pha chế Real-time (`/project/barista`):**
  - Tự động polling feed `/project/barista/feed` và phát âm báo khi có đơn mới hoặc khi khách bấm *"Tôi đã chuyển khoản"* (hiển thị nhãn cam **"Khách báo đã CK"**).
  - Quản lý trực quan các cột trạng thái: **Chờ thanh toán** → **Chờ pha chế (`pending`)** → **Đang pha chế (`preparing`)** → **Hoàn tất (`served`)**.
  - Thao tác 1 chạm: **Đã nhận tiền (Chuyển pha chế)** (tự động cộng điểm Loyalty cho khách), **Bắt đầu pha chế**, **Đã lên món (Hoàn tất)**, **Hủy đơn** (khi chưa thanh toán) và **Hoàn tiền nội bộ (`refund`)**.
- **In Bill Nhiệt 80mm & Tem Dán Ly 50x30mm:**
  - `/project/orders/{id}/print`: phiếu in nhiệt khổ **80mm** thể hiện đầy đủ tên món, bộ tùy chọn đã chốt giá (`Size L (+7.000đ)`, mức đường, mức đá, topping), ghi chú in đậm, giảm giá voucher và thông tin thanh toán.
  - `/project/orders/{id}/labels`: tem dán ly khổ **50x30mm** cho từng ly để nhân viên dán trực tiếp lên cốc khi pha chế.
- **Quản lý Bàn ăn, Mã QR & Đặt bàn (`/project/tables`):**
  - Xem sơ đồ bàn, **nhấn trực tiếp vào từng thẻ bàn** để mở nhanh danh sách món đang gọi trong phiên hiện tại (kèm tùy chọn/ghi chú) và thời gian chờ thực tế (`Đang chờ món` / `Đã lên đủ`), in thẻ QR từng bàn (`/qr-print`) hoặc in hàng loạt tất cả bàn (`/qr-print-all`).
  - **Tái tạo mã QR chống spam (`/regenerate-qr`)** khi cần đổi token QR của bàn.
  - Trả bàn trống (`/release`), tạo và cập nhật trạng thái đặt bàn trước (`reservations`).

---

### 3.3. Web Quản trị Hệ thống (`admin` — `/project/*`)

- **Dashboard Tổng quan (`/project/dashboard`):** Thống kê doanh thu, số lượng đơn hàng, khách hàng và top sản phẩm bán chạy.
- **Quản trị Thực đơn & Bộ tạo món thông minh (`/project/products`):**
  - Đầy đủ 15 món mẫu thuộc 4 danh mục (`Cà phê`, `Trà trái cây`, `Sinh tố`, `Bánh ngọt`) kèm ảnh JPEG 600x600 và mô tả ngắn.
  - Nhóm tùy chọn phân loại hợp lý theo từng loại món:
    - **Cà phê:** Chọn Size, Mức đường, Mức đá, Topping (`Kem cheese`, `Trân châu đen`, `Thạch cà phê`, `Thêm 1 shot Espresso`).
    - **Trà trái cây:** Chọn Size, Mức đường, Mức đá, Topping (`Thạch trái cây`, `Trân châu trắng`, `Kem cheese`, `Trái cây tươi thêm`).
    - **Sinh tố:** Chọn Size, Độ ngọt (`Ngọt vừa`, `Ít ngọt 70%`, `Ít ngọt 50%`, `Không thêm đường`), Topping (`Sữa đặc thêm`, `Dừa khô giòn`, `Kem tươi (Whipping)`, `Thạch trái cây`) — không gắn tùy chọn Mức đá.
    - **Bánh ngọt:** Không có nhóm tùy chọn.
  - **Upload ảnh an toàn:** Chỉ chấp nhận `JPEG`, `JPG`, `PNG`, `WEBP` tối đa 2MB; kiểm tra nội dung ảnh qua `getimagesize` và **chặn tuyệt đối `.svg`**.
  - **Gợi ý tạo món thông minh (`/project/suggestions/*`):** Tự động gợi ý tên món, khoảng giá, danh mục, bộ Size, Mức đường/đá và Topping phổ biến; lưu món + tùy chọn nháp trong 1 transaction nguyên tử.
  - Quản lý nhóm tùy chọn & lựa chọn con trên trang Sửa món (`/option-groups/*`, `/options/*`) và gạt nhanh trạng thái **Còn hàng / Hết hàng** 1 chạm.
- **Quản trị Danh mục (`/project/categories`):** Tạo, sửa, xóa mềm và khôi phục danh mục đồ uống.
- **Quản trị Voucher & Kho Đổi thưởng (`/project/vouchers`):** Hỗ trợ 3 loại voucher (`fixed` — giảm tiền cố định, `percent` — giảm % có trần tối đa, `free_item` — tặng 1 món cụ thể), cấu hình điểm quy đổi, đơn tối thiểu và bật/tắt 1 chạm.
- **Cấu hình Ngân hàng VietQR (`/project/bank-settings`):** Chọn ngân hàng, nhập số tài khoản, tên chủ tài khoản, mẫu QR (`compact2`, ...) kèm **Live Preview VietQR** tức thì và công tắc *Chế độ Demo tự động duyệt*.
- **Quản trị Khách hàng & Loyalty (`/project/customers`):** Thêm/sửa/khóa khách hàng, xem sổ cái lịch sử điểm (`/points`), điều chỉnh điểm thủ công có ghi chú, cấu hình ngưỡng & hệ số hạng thành viên, voucher sinh nhật.
- **Quản trị Nhân sự (`/project/users`):** Tạo/sửa nhân viên (`admin`, `staff`), khóa/mở khóa tài khoản (`toggle-lock`).
- **Lịch sử Đơn hàng (`/project/orders`):** Tra cứu chi tiết đơn hàng, lịch sử thanh toán và hoàn tiền.
- **Thùng rác & Xóa mềm (`SoftDeletes`):** Áp dụng đồng bộ cho **Sản phẩm, Danh mục, Voucher, Khách hàng** kèm cột sinh ảo `active_key` và chỉ mục `UNIQUE(col, active_key)` cho phép tạo mới lại tên/mã/SĐT sau khi xóa mềm, đồng thời bảo vệ dữ liệu tham chiếu khi xóa vĩnh viễn và giữ nguyên 100% hóa đơn/tem/lịch sử điểm cũ qua `withTrashed()`.

---

## 4. Nghiệp vụ Cốt lõi & Tác vụ Tự động

### 4.1. Cơ chế Tích điểm & Hạng thành viên (`LoyaltyService`)
- Quy đổi mặc định (`config/cafe.php`): `10.000đ = 1 điểm`, `1 điểm = 1.000đ`, tối đa giảm `50%` tổng hóa đơn khi dùng điểm tại POS.
- **3 Hạng thành viên** xét theo `lifetime_points` (cấu hình trong bảng `settings`):
  - **Đồng:** từ `0` điểm — hệ số nhân điểm **`x1.0`**
  - **Bạc:** từ `100` điểm — hệ số nhân điểm **`x1.2`**
  - **Vàng:** từ `300` điểm — hệ số nhân điểm **`x1.5`**
- Mọi thao tác cộng/trừ/hoàn điểm đều thực hiện trong `DB::transaction` + `lockForUpdate()` và ghi 1 dòng đối soát vào bảng `point_transactions`.

### 4.2. Bảo toàn Giá Snapshot & Hoàn tiền
- **Server tự tính giá:** Khi tạo đơn (`/api/customer/orders`), `PrepaidOrderService` luôn tự tra giá gốc sản phẩm, phụ phí của từng tùy chọn và mức giảm voucher từ DB — bỏ qua mọi giá trị tiền do client gửi lên.
- **Khóa Snapshot:** Tên nhóm, tên lựa chọn và phụ phí được lưu cứng vào `order_item_options`, đảm bảo hóa đơn cũ không bị thay đổi khi Admin chỉnh giá menu sau này.
- **Hoàn tiền (`refund`):** Ghi nhận bút toán hoàn tiền nội bộ (`payment_status = refunded`), thu hồi điểm đã cộng (không để số dư âm) và hoàn lại voucher vào ví khách hàng.

### 4.3. Tác vụ Lập lịch Tự động (`routes/console.php`)
- `orders:expire-unpaid` *(chạy mỗi phút)*: Tự động hủy các đơn `unpaid` quá hạn (mặc định **10 phút** cho VietQR, **60 phút** cho tiền mặt tại quầy) và giải phóng voucher đang bị giữ.
- `loyalty:grant-birthday-vouchers` *(chạy lúc 07:00 hằng ngày)*: Tự động tặng voucher sinh nhật (`FREE_CFSD`, hiệu lực 14 ngày) vào ví khách hàng đúng ngày sinh, tối đa 1 lần/năm.

---

## 5. Tổng quan REST API (`backend-admin/routes/api.php`)

| Nhóm API | Method & Endpoint chính | Mô tả |
| :--- | :--- | :--- |
| **Kiểm tra kết nối** | `GET /api/ping` | Endpoint công khai phục vụ Mobile App kiểm tra kết nối Dynamic-IP |
| **Xác thực Khách hàng** | `POST /api/customer/register`, `POST /api/customer/login`, `POST /api/customer/logout`, `GET/PUT /api/customer/profile` | Đăng ký, đăng nhập Sanctum Token, cập nhật hồ sơ & ngày sinh |
| **Bàn QR & Thực đơn** | `GET /api/customer/tables/verify-qr`, `GET /api/customer/categories`, `GET /api/customer/products`, `GET /api/customer/products/{id}` | Xác thực QR bàn, lấy danh mục, danh sách món và nhóm tùy chọn động |
| **Loyalty & Voucher** | `GET /api/customer/vouchers`, `POST /api/customer/vouchers/{id}/redeem`, `GET /api/customer/my-vouchers`, `GET /api/customer/point-transactions` | Danh sách ưu đãi, đổi điểm lấy voucher, ví voucher và lịch sử điểm |
| **Đơn hàng Trả trước** | `GET /api/customer/orders`, `POST /api/customer/orders`, `GET /api/customer/orders/{id}`, `POST /api/customer/orders/{id}/confirm-transfer`, `POST /api/customer/orders/{id}/cancel` | Đặt món VietQR/Tiền mặt, báo đã chuyển khoản, theo dõi tiến trình và hủy đơn |
| **POS Nội bộ (Staff/Admin)** | `/api/auth/login`, `/api/orders/*`, `/api/tables`, `/api/customers`, `/api/reservations/*`, `/api/history/today`, `/api/suggestions/*` | API vận hành quầy POS, quản lý bàn, đặt bàn và gợi ý tạo món |

---

## 6. Tài khoản Kiểm thử & Voucher Mẫu

### Tài khoản mặc định (Seed sẵn)

| Phân hệ | Vai trò | Tài khoản | Mật khẩu | Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Web Admin** (`/project/login`) | Quản trị viên (`admin`) | `admin@coffee.test` | `Admin@123` | Toàn quyền quản trị hệ thống |
| **Web Pha chế** (`/project/login`) | Pha chế / Thu ngân (`staff`) | `staff1@coffee.test` | `Staff@123` | Vào thẳng Kanban Pha chế `/project/barista` |
| **Web Pha chế** (`/project/login`) | Thu ngân 2 (`staff`) | `staff2@coffee.test` | `Staff@123` | Vào thẳng Kanban Pha chế `/project/barista` |
| **Mobile App** | Khách hàng VIP (Hạng Bạc) | `0912345678` | `123456` | Sẵn **120 điểm** |
| **Mobile App** | Khách hàng (Hạng Đồng) | `0901234567` | `123456` | Sẵn **50 điểm** |

### 4 Voucher đổi thưởng mẫu

| Mã Voucher | Loại | Nội dung ưu đãi | Điểm đổi |
| :--- | :--- | :--- | :---: |
| `GIAM15K` | `fixed` | Giảm 15.000đ cho đơn từ 40.000đ | 15 điểm |
| `GIAM25PT` | `percent` | Giảm 25% (tối đa 30.000đ) cho đơn từ 60.000đ | 25 điểm |
| `FREE_CFSD` | `free_item` | Tặng 1 ly Cà phê sữa đá miễn phí 0đ | 40 điểm |
| `FREE_TDCS` | `free_item` | Tặng 1 ly Trà đào cam sả miễn phí 0đ | 50 điểm |

---

## 7. Hướng dẫn Cài đặt & Khởi chạy

### Cách 1: Chạy nhanh bằng Docker Compose (Khuyên dùng)

Tại thư mục gốc dự án (`laptrinhungdung/`):

```bash
# Tự động build PHP-Apache (cổng 8000), MySQL 8.0 (cổng 3307), khởi tạo DB trống -> migrate -> db:seed (15 món + ảnh + tùy chọn + settings) & chạy Scheduler
# Không cần tạo file .env tay: APP_KEY và DB_* lấy trực tiếp từ giá trị mặc định trong docker-compose.yml
docker compose up -d --build

# Xem log khởi chạy
docker compose logs -f app

# Kiểm tra Laravel Scheduler
docker compose exec app php artisan schedule:list
```

- **Web Admin, POS & Pha chế:** `http://127.0.0.1:8000/project/login`
- **Bản Menu tại quầy (Xem / In A4):** `http://127.0.0.1:8000/menu` *(tên quán / địa chỉ / hotline đọc từ bảng `settings` với các key `shop_name`, `shop_address`, `shop_phone`; để trống sẽ tự ẩn)*
- **API Ping:** `http://127.0.0.1:8000/api/ping`

### Cách 2: Chạy trực tiếp trên máy Local

#### 1) Backend Laravel (`backend-admin/`)
```bash
cd backend-admin
composer install
cp .env.example .env          # Chỉnh thông số DB_* phù hợp với MySQL/MariaDB local
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

*(Tùy chọn chạy Scheduler trên local nếu test tự động hủy đơn quá hạn / tặng quà sinh nhật: `php artisan schedule:work`)*

#### 2) Mobile App Expo (`mobile-app/`)
```bash
cd mobile-app
npm install
cp .env.example .env          # Sửa EXPO_PUBLIC_API_URL=http://<IP_LAN_MAY_TINH>:8000/api
npx expo start -c
```

#### Lưu ý khi test bằng điện thoại thật (iPhone / Android)
- Đảm bảo cổng `8000` (và `8081` nếu chạy Expo LAN) không bị tường lửa (UFW / `firewalld` / Windows Defender) chặn.
- Với **iPhone (Expo Go)**: bật quyền **Cài đặt → Quyền riêng tư & Bảo mật → Mạng cục bộ → Expo Go**.
- Nếu máy tính đang dùng **Hotspot từ điện thoại** hoặc Wi-Fi bị chặn giao tiếp nội bộ (AP Isolation), có thể khởi chạy Expo qua `--tunnel` và mở HTTPS tunnel cho cổng `8000`:
  ```bash
  # Terminal 1: Tạo HTTPS tunnel cho Backend Laravel
  ssh -R 80:127.0.0.1:8000 nokey@localhost.run

  # Terminal 2: Khởi chạy Expo qua tunnel
  cd mobile-app && npx expo start --tunnel -c
  ```
  Sau đó dán URL `https://...` vào mục **Đổi IP** trên màn hình Đăng nhập của App → **Kiểm tra kết nối** → **Lưu & Tiếp tục**.

### Build file cài đặt `.apk` cho Android (EAS Build)

```bash
cd mobile-app
npx eas-cli@latest login
npx eas build -p android --profile preview
```

---

## 8. Kiểm thử & Tài liệu Bổ trợ

### Chạy kiểm thử tự động

```bash
# Kiểm thử toàn bộ Backend (63 tests / 1456 assertions)
cd backend-admin
php artisan test

# Kiểm tra ESLint cho Mobile App
cd mobile-app
npm run lint
```

### Tài liệu liên quan trong repo
- [HUONG_DAN_DEMO_VA_NOP_BAI.md](HUONG_DAN_DEMO_VA_NOP_BAI.md) — Kịch bản demo 5 phút nghiệm thu & các lưu ý kỹ thuật.
- [backend-admin/docs/nguon-anh.md](backend-admin/docs/nguon-anh.md) — Danh mục nguồn & bản quyền 15 ảnh sản phẩm mẫu.
- [backend-admin/docs/DEPLOY.md](backend-admin/docs/DEPLOY.md) — Hướng dẫn triển khai chi tiết.
- [backend-admin/docs/api-routes.txt](backend-admin/docs/api-routes.txt) — Danh sách route API.
