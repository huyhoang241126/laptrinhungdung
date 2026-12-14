# Báo cáo Kiểm toán Hệ thống (Audit) — Coffee Shop QR POS & Loyalty

- **Ngày audit:** 14/12/2026
- **Commit `HEAD`:** `1db552b2ee91d1b912c24478422298b2fd2312f3` (nhánh `main`)
- **Kết quả chạy kiểm thử tại thời điểm audit:**
  - Backend (`cd backend-admin && php artisan test`): **79 / 79 tests pass**, **1.678 assertions**, thời gian `26,79s`.
  - Mobile (`cd mobile-app && npm run lint`): **Pass** (0 lỗi ESLint).

---

## (a) Đối chiếu từng tính năng trong `README.md` với code thực tế

### 1. Bảng đối chiếu theo phân hệ

| Phân hệ / Tính năng (theo `README.md`) | Trạng thái | Bằng chứng trong code thực tế | Ghi chú / Phần thiếu |
| :--- | :---: | :--- | :--- |
| **Mobile: Cấu hình Dynamic-IP & Ping** | Đã có | `mobile-app/src/screens/ServerConfigScreen.js`, `mobile-app/src/services/api.js` (`normalizeServerUrl`, `pingServer`), `GET /api/ping` | Hoạt động đúng |
| **Mobile: Đăng ký / Đăng nhập / SĐT** | Đã có *(có lỗ hổng)* | `CustomerAuthController.php`, `LoginScreen.js`, `RegisterScreen.js` | Chưa có rate limit API; luôn hiện nút điền nhanh tài khoản demo kể cả bản release |
| **Mobile: Đổi mật khẩu / Hồ sơ** | Chưa hoàn chỉnh | `ProfileScreen.js:62-73`, `CustomerAuthController.php:200-211` | Có đổi mật khẩu (yêu cầu `current_password`) nhưng **chưa thu hồi token thiết bị khác** và **chưa có chức năng quên mật khẩu** |
| **Mobile: Trang chủ, Quét QR bàn & Mang đi** | Đã có | `HomeScreen.js`, `QrScannerScreen.js`, `MenuScreen.js`, `CustomerCatalogController.php` | Đầy đủ |
| **Mobile: Tùy chọn món & Giỏ hàng gộp dòng** | Đã có *(chưa Idempotent)* | `CartContext.js`, `CartScreen.js`, `PrepaidOrderService.php:473-535` | `PrepaidOrderService` tự tính giá và snapshot `order_item_options`; `POST /api/customer/orders` **chưa có `Idempotency-Key`** |
| **Mobile: Thanh toán VietQR & Theo dõi đơn** | Đã có | `PaymentQrScreen.js`, `OrderDetailScreen.js`, `OrdersScreen.js`, `CustomerOrderController.php` | Polling 4 giây/lần; chưa có Push Notification và webhook ngân hàng |
| **Mobile: Đổi Voucher, Sổ điểm, Dark Mode** | Đã có | `RewardsScreen.js`, `PointHistoryScreen.js`, `ThemeContext.js` | Đầy đủ; chỉ thiếu đặt bàn trước trên Mobile |
| **Web Staff/Admin: Bán tại quầy POS (`/project/pos`)** | Đã có | `PosController.php`, `StorePosOrderRequest.php`, `admin/pos/index.blade.php` | Có `client_request_id` + `Cache::lock` chống bấm đúp |
| **Web Staff/Admin: Pha chế gần thời gian thực (polling) (`/project/barista`)** | Đã có | `BaristaController.php`, `admin/barista/index.blade.php` | Polling `/project/barista/feed`, xác nhận tiền, chuyển trạng thái, hủy, hoàn tiền có modal xác nhận |
| **Web Staff/Admin: In Bill 80mm & Tem 50x30mm** | Đã có | `OrderController::print`, `OrderController::labels`, `admin/orders/print.blade.php` | Đầy đủ |
| **Web Staff/Admin: Bàn QR & Xem món theo bàn** | Đã có | `TableController.php` (`index`, `currentOrders`, `regenerateQr`, `release`), `admin/tables/index.blade.php` | Có nút **Xem món** & modal theo dõi gần thời gian thực (polling) theo `occupied_at`, quản lý `reservations` trên Web |
| **Menu công khai tại quầy (`/menu`)** | Đã có | `PublicMenuController.php`, `resources/views/public/menu.blade.php` | *(Chưa có mục cấu hình `shop_name`/`shop_address`/`shop_phone` trên giao diện Admin Web, mới đọc từ `settings`)* |
| **Web Admin: Dashboard (`/project/dashboard`)** | Chưa hoàn chỉnh | `DashboardController.php`, `admin/dashboard/index.blade.php` | `README.md` (dòng 94) ghi có **"top sản phẩm bán chạy"** nhưng thực tế **không có**; thiếu lọc khoảng ngày/phương thức và báo cáo xuất CSV/Excel |
| **Web Admin: Thực đơn & Gợi ý tạo món** | Đã có | `ProductController.php`, `ProductOptionController.php`, `MenuSuggestionController.php` | Đã chặn `.svg`, kiểm tra `getimagesize` |
| **Web Admin: Danh mục, Voucher, Khách hàng, Nhân viên, Đơn hàng** | Đã có | `CategoryController`, `VoucherController`, `CustomerController`, `UserController`, `OrderController` | Áp dụng `SoftDeletes` + `active_key` cho 4 bảng cốt lõi |
| **Web Admin: Cấu hình VietQR (`/project/bank-settings`)** | Đã có *(thiếu cảnh báo)* | `BankSettingController.php`, `admin/bank_settings/edit.blade.php` | Mặc định `auto_approve_demo = false`, nhưng chưa có cảnh báo nổi bật toàn cục khi bật |
| **Scheduler (`routes/console.php`)** | Đã có | `orders:expire-unpaid`, `loyalty:grant-birthday-vouchers` | Chạy nền qua `docker/entrypoint.sh` |
| **Audit Log hệ thống** | Thiếu | Chưa có bảng/model/trang `audit_logs` | Chỉ có `point_transactions` cho điểm và `refunds` cho hoàn tiền |

### 2. Các điểm mâu thuẫn giữa `README.md` / tài liệu với code thực tế

1. **File `.sql` đã bị xóa nhưng tài liệu vẫn nhắc:**
   - `README.md` (dòng 49) liệt kê `ltapp*.sql`, `HUONG_DAN_DEMO_VA_NOP_BAI.md` (dòng 7, 106) nhắc `ltapp_v2.sql` và `ltapp_v3.sql`, nhưng cả 3 file `.sql` đã bị xóa khỏi repo ở commit `1db552b`.
2. **Số lượng test trong `README.md` bị cũ:**
   - `README.md` (dòng 248) ghi `63 tests / 1456 assertions`, trong khi bộ test thực tế hiện có **79 tests / 1.678 assertions**.
3. **Top sản phẩm bán chạy trên Dashboard không tồn tại trong code:**
   - `README.md` (dòng 94) mô tả Dashboard có *"top sản phẩm bán chạy"*, nhưng `DashboardController.php` chỉ tính KPI hôm nay, biểu đồ doanh thu 7 ngày, trạng thái bàn và 8 đơn gần nhất.
4. **Mật khẩu Admin trong `.env.example` không khớp `DatabaseSeeder`:**
   - `backend-admin/.env.example` (dòng 30) khai báo `ADMIN_PASSWORD=admin123`, `backend-admin/.env.docker.example` (dòng 22) khai báo `ADMIN_PASSWORD=Admin@123`, nhưng `DatabaseSeeder.php:27` hardcode trực tiếp `Hash::make('Admin@123')` và không đọc `env('ADMIN_PASSWORD')`.
5. **Đổi mật khẩu trên Mobile chưa hoàn chỉnh theo chuẩn bảo mật:**
   - `ProfileScreen.js` cho phép đổi mật khẩu thông qua `PUT /api/customer/profile`, nhưng không thu hồi các token ở thiết bị khác khi đổi mật khẩu và không có API riêng hay luồng quên mật khẩu.

---

## (b) Kiểm tra Bảo mật, Phân quyền & Vận hành

### 1. Middleware phân quyền cho toàn bộ `/project/*` và `/api/*`

- **Web Portal (`backend-admin/routes/web.php`):**
  - Công khai: `GET /menu` (`PublicMenuController@index`), `GET/POST /project/login`.
  - Nhóm `['auth', 'active', 'web.staff']` (`Admin` và `Staff` đang `active`, chặn `Customer` với 403):
    - `POST /project/logout`
    - `/project/pos/*` (bán tại quầy)
    - `/project/barista/*` (Kanban pha chế, `confirm-payment`, `status`, `cancel`, `refund`)
    - `/project/orders/{id}/print`, `/project/orders/{id}/labels`, `/project/orders/{id}/refund`
    - `/project/tables/*` (`index`, `current-orders`, `qr-print*`, `regenerate-qr`, `release`, `reservations/*`)
  - Nhóm `['auth', 'active', 'admin.only']` (chỉ `admin`, `staff` nhận 403):
    - `/project`, `/project/dashboard`, `POST/PUT/DELETE /project/tables/*`
    - `/project/users/*`, `/project/categories/*`, `/project/products/*` (+ `option-groups`, `options`), `/project/suggestions/*`, `/suggestions/*`
    - `/project/vouchers/*`, `/project/bank-settings`, `/project/customers/*`, `GET /project/orders`, `GET /project/orders/{id}`
- **API Mobile Khách hàng (`backend-admin/routes/api.php`):**
  - Công khai: `GET /api/ping`, `POST /api/customer/register`, `POST /api/customer/login`.
  - Nhóm `['auth:sanctum', 'customer.active']`: bắt buộc token thuộc `App\Models\Customer`, chưa bị khóa/xóa mềm (nếu khóa/xóa mềm sẽ xóa token và trả `403`). Đều kiểm tra ownership (`customer_id`) trong `CustomerOrderController` và `LoyaltyService::calculateVoucherDiscount`.
- **API POS nội bộ (`backend-admin/routes/api.php`):**
  - Công khai: `POST /api/auth/login`.
  - Nhóm `['auth:sanctum', 'active']` (chặn `Customer`, cho phép `admin`/`staff` là `User`): `/api/orders/*`, `/api/tables`, `/api/customers` (chỉ Admin được sửa `points`), `/api/reservations/*`, `/api/history/today`, `/api/me/*`.
  - Nhóm `admin.only` lồng thêm: `/api/suggestions/*`.
  - **Lưu ý phân quyền:** cả Web (`/project/barista/orders/{order}/refund`, `/project/orders/{id}/refund`) và API (`/api/orders/{id}/refund`, `/api/orders/{id}/cancel`) đều cho phép `staff` thực hiện hoàn tiền/hủy đơn; hiện chưa tách riêng quyền hoàn tiền cho Admin hoặc ghi Audit Log chi tiết thao tác nhạy cảm ngoài bảng `refunds`.

### 2. Rate limit (`throttle`)
- Hiện tại **chỉ có `POST /project/login` gắn `throttle:10,1`** (`routes/web.php:43`).
- Các endpoint nhạy cảm còn lại **chưa có rate limit**:
  - `POST /api/customer/login` (rủi ro brute-force SĐT/mật khẩu)
  - `POST /api/customer/register` (rủi ro spam tạo tài khoản hàng loạt)
  - `POST /api/auth/login` (rủi ro brute-force tài khoản `staff`/`admin`)
  - `POST /api/customer/orders/{id}/confirm-transfer` (nguy cơ spam xác nhận / kích hoạt `auto_approve_demo`)
  - `POST /api/customer/vouchers/{id}/redeem` và `POST /api/customer/orders`

### 3. Thời hạn Token Sanctum
- `backend-admin/config/sanctum.php:53`: `'expiration' => null` — Token Sanctum **không bao giờ tự hết hạn** cho tới khi người dùng đăng xuất hoặc bị khóa/xóa tài khoản.

### 4. Cấu hình CORS
- Trong `backend-admin/config/` **chưa có file `cors.php`** được publish; ứng dụng đang dùng cấu hình mặc định của framework (`vendor/laravel/framework/config/cors.php:18-32`):
  - `'paths' => ['api/*', 'sanctum/csrf-cookie']`
  - `'allowed_origins' => ['*']`, `'allowed_methods' => ['*']`, `'allowed_headers' => ['*']`
- Trên production nên cho phép cấu hình qua biến môi trường (`CORS_ALLOWED_ORIGINS`) thay vì mở `*` mặc định khi cần siết tên miền web.

### 5. Race Condition & Idempotency (Tạo đơn / Đổi Voucher / Thanh toán)
- **Đã xử lý tốt ở tầng Transaction & Lock:**
  - `LoyaltyService::redeemVoucher` (`LoyaltyService.php:253-331`): chạy trong `DB::transaction`, dùng `lockForUpdate()` trên `Customer`, `Voucher` và đếm `CustomerVoucher` (nếu có `usage_limit_total` / `per_customer_limit`).
  - `PrepaidOrderService::createCustomerOrder` (`PrepaidOrderService.php:119-277`): `lockForUpdate()` trên `DiningTable` và `CustomerVoucher`, kiểm tra `status === 'unused'` trước khi cập nhật `used` nên **1 voucher không thể bị dùng trùng trên 2 đơn đồng thời**.
  - `PrepaidOrderService::confirmPayment` (`PrepaidOrderService.php:616-693`): `lockForUpdate()` trên `Order`, chặn xác nhận thanh toán 2 lần và chỉ cộng điểm 1 lần qua `LoyaltyService::awardPoints`.
  - `PrepaidOrderService::createCounterPosOrder` (`PrepaidOrderService.php:297-466`): đã có `Cache::lock` + `client_request_id` (lưu 5 phút) chống bấm đúp tại quầy POS.
- **Điểm hở còn tồn tại:**
  - `POST /api/customer/orders` (`CustomerOrderController::store` & `mobile-app/src/screens/CartScreen.js:155-180`): **không hỗ trợ `Idempotency-Key` / `client_request_id`**. Nếu mạng lag khiến khách bấm lại hoặc app retry ở mức transport, server sẽ tạo 2 đơn hàng giống nhau (khi chưa dùng voucher).
  - `POST /api/customer/vouchers/{id}/redeem`: nếu khách bấm đúp khi vẫn đủ điểm và chưa chạm `per_customer_limit`, cả 2 request đều hợp lệ và trừ điểm 2 lần tạo 2 voucher (chưa có `Idempotency-Key`).

### 6. `usesCleartextTraffic` trên Mobile
- `mobile-app/app.json:45-47` cấu hình tĩnh `"usesCleartextTraffic": true` trong `expo-build-properties`.
- Toàn bộ build (`preview` lẫn `production`) đều cho phép HTTP không mã hóa (`cleartext`). Nên chuyển sang `app.config.js` để bật `true` cho môi trường dev/preview (LAN chấm đồ án) và tắt (`false`) cho bản `production`.

### 7. Nút điền nhanh tài khoản test & lộ thông tin đăng nhập
- `mobile-app/src/screens/LoginScreen.js:31-36, 197-219`: luôn hiển thị 2 chip điền nhanh `0901234567` và `0912345678` (mật khẩu `123456`), **không kiểm tra `__DEV__` hay flag môi trường build**.
- `backend-admin/resources/views/admin/auth/login.blade.php:82, 93-96`: tự điền sẵn `value="{{ old('email', 'admin@coffee.test') }}"` vào ô email và **hiển thị trực tiếp cả tài khoản lẫn mật khẩu `Admin@123`, `Staff@123`** trên giao diện đăng nhập công khai mà không kiểm tra `app()->isLocal()`.

### 8. Công tắc "Demo tự động duyệt" (`auto_approve_demo`)
- `BankSetting::current()` (`BankSetting.php:39`), migration `2026_11_25_000003` và `DatabaseSeeder.php:345` đều đặt mặc định là `false`.
- Tuy nhiên:
  - Khi bật lên trên `/project/bank-settings`, **chưa có banner cảnh báo toàn cục** trên header Web Admin / Pha chế (`/project/barista`, `/project/dashboard`) để nhắc nhân viên rằng hệ thống đang tự duyệt chuyển khoản không cần kiểm tra tiền về.
  - Ở production chưa có khóa an toàn (VD: biến env `ALLOW_DEMO_AUTO_APPROVE` hoặc cảnh báo rõ khi `APP_ENV=production`).

### 9. Cấu hình Docker & Secret
- `docker-compose.yml` (gốc):
  - Có `db.healthcheck`, nhưng dòng 17 **hardcode mật khẩu `-pcoffee_secret`** trong `mysqladmin ping` → nếu đổi `DB_PASSWORD` trong `.env`, healthcheck của `db` sẽ báo unhealthy và `app` không khởi động được.
  - `environment` của `app` (dòng 37, 46–47) chứa giá trị fallback cho `APP_KEY` (`base64:gIVkZhhDThzNeH4Sniz/sQ7SaZAkf+cvGj0aMy/Hyto=`) và `DB_PASSWORD` (`coffee_secret`) trực tiếp trong file được commit.
  - Service `app` **chưa có `healthcheck`** (dù Laravel đã bật endpoint `health: '/up'` trong `bootstrap/app.php:19`).
- Tồn tại 2 file compose song song: `docker-compose.yml` ở gốc (`mysql:8.0`) và `backend-admin/docker-compose.yml` (`mariadb:10.11`, biến môi trường bắt buộc `${DB_PASSWORD}`, `${APP_KEY}`) dễ gây nhầm lẫn khi bảo trì.

---

## (c) Hiện trạng các file `ltapp*.sql` và cơ chế khởi tạo DB

1. **Tình trạng hiện tại:** Trong working tree ở `HEAD` (`1db552b`), **không còn file `.sql` nào** (`ltapp.sql`, `ltapp_v2.sql`, `ltapp_v3.sql` đều đã bị xóa ở commit `1db552b`). Có thể truy xuất lại từ commit trước đó (`e3a4dd6`) nếu cần lưu trữ tham khảo.
2. **Docker đang nạp DB bằng cách nào:**
   - `docker-compose.yml` không mount bất kỳ file `.sql` nào vào `/docker-entrypoint-initdb.d`.
   - `docker/entrypoint.sh` kết nối MySQL rỗng → tự chạy `php artisan migrate --force` (21 files migration) → nếu bảng `users` trống (`0` dòng) thì chạy `php artisan db:seed --force` và tự chép 15 ảnh từ `backend-admin/database/seed-images/products/` vào `storage/app/public/products/`.
3. **Kết luận:** Nguồn chân lý duy nhất cho schema & dữ liệu mẫu hiện tại là **migrations + seeders** (khớp 100%). Tài liệu `README.md` và `HUONG_DAN_DEMO_VA_NOP_BAI.md` vẫn còn chữ nhắc tới `ltapp*.sql` nên cần đồng bộ lại ở Giai đoạn 1.

---

## (d) Độ phủ kiểm thử hiện tại & các phần chưa có test

### 1. Thống kê hiện tại *(Cập nhật sau Giai đoạn 5)*
- **Backend (`backend-admin/tests/`):** 21 file test (**20 Feature + 1 Unit**), **110 test / 2.088 assertions — tất cả đang pass** trên MySQL 8.0 (`ltapp_test`).
- **Mobile (`mobile-app/`):** `npm run lint` (`expo lint`) 0 lỗi và **3 Jest test suites / 8 tests PASS** (`CartContext.test.js`, `utils.test.js`, `apiInterceptor.test.js`).
- **Sơ đồ & Tài liệu:** 25 file migration / 24 bảng (`docs/ERD.md`), 14 màn hình Mobile, 92 route `/project/*`, 51 route `/api/*`, 20 endpoints Mobile trong `docs/openapi.yaml`.
- **Chi tiết danh sách file test Backend:**
  - `Unit/CafeCalculatorTest.php`, `Feature/CoffeePosApiTest.php`, `Feature/Stage1SchemaAndSeedTest.php`, `Feature/Stage2ServicesTest.php`, `Feature/Stage2SecurityAndProductionTest.php`, `Feature/Stage3CustomerApiTest.php`, `Feature/Stage3PasswordManagementTest.php`, `Feature/Stage3ReportsTest.php`, `Feature/Stage3AuditLogTest.php`, `Feature/Stage4WebAdminTest.php`, `Feature/StageAProductOptionsTest.php`, `Feature/StageBOrderLifecycleAndPaymentTest.php`, `Feature/StageCLoyaltyCompleteTest.php`, `Feature/StageTrashSoftDeletesTest.php`, `Feature/SecurityAndAdminTest.php`, `Feature/MenuBuilderSuggestionAndDraftTest.php`, `Feature/SizeAndOptionSuggestionTest.php`, `Feature/StaffPosWebTest.php`, `Feature/PublicCounterMenuTest.php`, `Feature/TableQrOverviewTest.php`, `Feature/WebUiSmokeTest.php`.

### 2. Các nhánh & trường hợp còn hở chưa có test
1. **Voucher `free_item` khi nâng Size / thêm Topping:** `LoyaltyService::calculateVoucherDiscount` xử lý nhánh món có sẵn trong giỏ (`$hasProductInCart = true`, trừ `freeProduct->price`), nhưng chưa có test khẳng định đúng số tiền chênh lệch phải trả khi khách chọn Size L / thêm Topping cho món tặng (hoặc đặt kèm ghi chú).
2. **Rate limit (`429 Too Many Requests`):** mới chỉ có throttle ở Web login (`throttle:10,1`), chưa có throttle và test cho `/api/customer/login`, `/api/customer/register`, `/api/auth/login`, `confirm-transfer`, `redeem`.
3. **Idempotency cho `POST /api/customer/orders` & `POST /api/customer/vouchers/{id}/redeem`:** mới có test bấm đúp cho `/project/pos/orders`, chưa có cho API mobile.
4. **Quyền truy cập API `staff` vs `admin` & `Customer` trên mọi nhánh API:** chưa có test bao phủ việc `staff` bị chặn `403` trên `/api/suggestions/*`, hoặc kiểm tra token Sanctum hết hạn.
5. **Hoàn tiền khi đơn dùng `refunded` xuất hiện trên `DashboardController`:** chưa có test kiểm chứng biểu đồ/KPI dashboard không bao giờ cộng nhầm đơn `refunded`.
6. **Toàn bộ logic Mobile:** `CartContext` (gộp dòng trùng tùy chọn + ghi chú, tính tổng tiền & ước tính voucher), `normalizeServerUrl`, `formatVnd`, luồng E2E cơ bản.

---

## (e) Danh sách lỗi & rủi ro xếp theo mức độ *(Cập nhật trạng thái sau Giai đoạn 5)*

| Mã | Mức độ | Vị trí | Mô tả vấn đề | Trạng thái xử lý |
| :---: | :---: | :--- | :--- | :--- |
| **H1** | **Cao** | `backend-admin/routes/api.php` | Thiếu `throttle` trên `/api/customer/login`, `/api/customer/register`, `/api/auth/login`, `/api/customer/orders/{id}/confirm-transfer`, `/api/customer/vouchers/{id}/redeem` (rủi ro brute-force & spam). | **Đã xử lý** (`79abb09`, `e826a12` — gắn `throttle` & `TRUSTED_PROXIES`) |
| **H2** | **Cao** | `backend-admin/config/sanctum.php:53` | `'expiration' => null` khiến Bearer Token không bao giờ hết hạn; kết hợp với việc đổi mật khẩu chưa thu hồi token các thiết bị khác. | **Đã xử lý** (`79abb09`, `ad384b8` — `SANCTUM_EXPIRATION=10080` = 7 ngày; `POST /api/customer/change-password` thu hồi toàn bộ token thiết bị khác) |
| **H3** | **Cao** | `backend-admin/resources/views/admin/auth/login.blade.php` & `mobile-app/src/screens/LoginScreen.js` | Trang login Web in sẵn email/mật khẩu `Admin@123`/`Staff@123` và App luôn hiện chip điền nhanh demo ở mọi môi trường (kể cả production). | **Đã xử lý** (`79abb09`, `f92a672` — ẩn/hiện qua `CAFE_SHOW_DEMO_LOGIN` & `EXPO_PUBLIC_SHOW_DEMO_LOGIN`) |
| **H4** | **Cao** | `mobile-app/app.json` → `app.config.js` | `usesCleartextTraffic: true` bật cố định cho cả profile `production` (rủi ro nghe lén/MITM trên mạng công cộng khi dùng bản release). | **Đã xử lý** (`f92a672` — `app.config.js` tách theo `APP_VARIANT`: tắt ở `production`, giữ `true` ở `preview`/`development`) |
| **H5** | **Cao** | `CustomerOrderController.php`, `CustomerLoyaltyController.php`, `CartScreen.js`, `RewardsScreen.js` | `POST /api/customer/orders` và `POST /api/customer/vouchers/{id}/redeem` chưa có `Idempotency-Key` chống tạo trùng đơn / đổi trùng voucher khi bấm đúp hoặc retry mạng. | **Đã xử lý** (`1861da5`, `9645248`, `8b0bd6a` — bảng `customer_idempotency_keys`, chỉ lưu `2xx`, giải phóng khi lỗi `4xx/5xx`, dọn bằng `idempotency:prune`, Mobile giữ key khi retry) |
| **M1** | **Trung bình** | `docker-compose.yml`, `.env.example` | `db.healthcheck` hardcode `-pcoffee_secret`, có fallback secret trong compose, service `app` chưa có `healthcheck`, song song 2 file `docker-compose.yml`. | **Đã xử lý** (`4ba8c88`, `e826a12` — sửa `db.healthcheck` đọc env, thêm `app.healthcheck` `/up`, thêm `.env.example` gốc; giữ `backend-admin/docker-compose.yml` vì `DEPLOY.md` tham chiếu) |
| **M2** | **Trung bình** | `BankSettingController.php`, `admin/layouts/app.blade.php` | Chưa có cảnh báo nổi bật trên toàn bộ Web Portal khi `auto_approve_demo = true`; chưa có kiểm soát bổ sung ở môi trường production. | **Đã xử lý** (`2ab3e0c` — hiển thị banner cảnh báo toàn Web Portal khi bật `auto_approve_demo`) |
| **M3** | **Trung bình** | `backend-admin/config/cors.php` | CORS trước đây dùng mặc định `'allowed_origins' => ['*']`, chưa cấu hình qua biến môi trường. | **Đã xử lý** (`79abb09` — publish `config/cors.php` đọc `CORS_ALLOWED_ORIGINS`, mặc định `*` không làm hỏng Expo Web) |
| **M4** | **Trung bình** | `DashboardController.php`, `ReportController.php` | Điều kiện truy vấn doanh thu dùng `payment_status = 'paid' OR status = 'completed'` mà không thêm `payment_status != 'refunded'`, đồng thời thiếu báo cáo chi tiết như README cũ mô tả. | **Đã xử lý** (`2ab3e0c`, `c51461d`..`4ab3547` — thống nhất qua `Order::scopeRevenueEligible()`, xây dựng `/project/reports` kèm lọc 366 ngày, top món, biểu đồ Chart.js cục bộ & xuất CSV BOM an toàn) |
| **M5** | **Trung bình** | Toàn bộ Web & API thao tác nhạy cảm | Thiếu bảng & giao diện `audit_logs` ghi vết người sửa giá món, chỉnh điểm thủ công, hoàn tiền, khóa tài khoản (ai, khi nào, cũ/mới). | **Đã xử lý** (`6e27d85`, `5891d6c`, `0e7f151`, `e6d53fd`, `7ad1e5d`, `7d41b01` — hoàn thiện bảng & trang `/project/audit-logs` bất biến chỉ Admin, ghi log nguyên tử trong `DB::transaction` cho toàn bộ 9 nhóm thao tác nhạy cảm, che số TK và chặn lộ secret) |
| **M6** | **Trung bình** | `backend-admin/database/seeders/DatabaseSeeder.php` & `.env.example` | `DatabaseSeeder` bỏ qua `ADMIN_PASSWORD` trong env; `.env.example` ghi `admin123` gây lệch tài liệu. | **Đã xử lý một phần** (`056778c` — đã sửa `.env.example` thành `Admin@123`; giữ seed cố định cho môi trường demo) |
| **M7** | **Trung bình** | `README.md`, `HUONG_DAN_DEMO_VA_NOP_BAI.md`, `backend-admin/docs/postman/` | Tài liệu nhắc tới `ltapp*.sql`, ghi sai số test, nhắc top sản phẩm bán chạy; Postman collection còn tên cũ (`ltapp.postman_collection.json`). | **Đã xử lý một phần** (`eeb8148`, `f105f69`, `f2792ef` — đã dọn `.sql` và cập nhật toàn bộ `README.md`, `HUONG_DAN_DEMO_VA_NOP_BAI.md`, `docs/openapi.yaml`; chỉ còn file `ltapp.postman_collection.json` cũ) |
| **M8** | **Trung bình** | `mobile-app/` & `.github/` | Chưa có unit test cho Mobile (`CartContext`, `normalizeServerUrl`, `formatVnd`), chưa có E2E và chưa có GitHub Actions CI. | **Đã xử lý** (`3587b40`, `dbfaaa9` — đã thêm 3 Jest test suites / 8 tests cho Mobile, GitHub Actions CI `.github/workflows/ci.yml` và bảng E2E thủ công `docs/TEST_CASES.md`) |
| **L1** | **Thấp** | Root repo | Thiếu `.gitignore` tổng ở thư mục gốc và thiếu `LICENSE` ở gốc repo. | **Đã xử lý** (`056778c` — thêm `.gitignore` và `LICENSE` MIT ở gốc) |
| **L2** | **Thấp** | `exercise-placeholder.*`, `seed-images/exercises/` | Còn sót 3 file mẫu từ đề tài cũ (*FitLife*) không được code nào dùng tới. | **Đã xử lý** (`4deb049` — đã xóa khỏi repo) |
| **L3** | **Thấp** | `mobile-app/.claude/`, `AGENTS.md`, `src/theme/ThemeContext.js` | File cấu hình công cụ phụ & file re-export 1 dòng nằm trong repo nguồn. | **Còn mở** *(mức thấp, không ảnh hưởng vận hành/bảo mật)* |
| **L4** | **Thấp** | `CustomerAuthController.php` | Thiếu cơ chế quên/cấp lại mật khẩu cho khách và đổi mật khẩu qua endpoint chuyên biệt. | **Đã xử lý** (`6e27d85`..`d2361f1` — `POST /api/customer/change-password`, Admin cấp MK tạm 1 lần, ép đổi qua HTTP `428`, `ChangePasswordScreen`) |

### Chi tiết các mục chưa đóng hoàn toàn (Lý do & Hướng xử lý đề xuất)

1. **`M6` — Mật khẩu seed cố định trong `DatabaseSeeder` (Đã xử lý một phần):**
   - **Lý do còn mở:** `DatabaseSeeder` dùng mật khẩu mẫu cố định (`Admin@123`, `Staff@123`, `123456`) nhằm bảo đảm lệnh `docker compose up -d --build` khởi tạo môi trường demo/chấm bài luôn khớp 100% với tài liệu hướng dẫn mà không cần tạo `.env` thủ công.
   - **Hướng xử lý khi triển khai thật:** Đọc `env('SEED_ADMIN_PASSWORD')` trong `DatabaseSeeder` khi `APP_ENV=production`, hoặc bắt buộc quản trị viên đổi mật khẩu ngay sau lần đăng nhập đầu tiên trên server thật.
2. **`M7` — File `backend-admin/docs/postman/ltapp.postman_collection.json` (Đã xử lý một phần):**
   - **Lý do còn mở:** Toàn bộ tài liệu dự án (`README.md`, `HUONG_DAN_DEMO_VA_NOP_BAI.md`, `docs/*.md`, `docs/openapi.yaml`) đã được đồng bộ hoàn toàn; riêng file collection Postman cũ trong `backend-admin/docs/postman/` được giữ nguyên để tránh ảnh hưởng tham chiếu cũ của nhóm trước khi nghiệm thu.
   - **Hướng xử lý đề xuất:** Import trực tiếp file chuẩn [docs/openapi.yaml](openapi.yaml) vào Postman để sinh lại collection mới nhất (đã đủ 20 endpoints kèm ví dụ request/response), sau đó có thể xóa `backend-admin/docs/postman/ltapp.postman_collection.json` ở đợt dọn repo sau bảo vệ.
3. **`L3` — File cấu hình phụ trợ `mobile-app/.claude/`, `AGENTS.md`, `src/theme/ThemeContext.js` (Còn mở):**
   - **Lý do còn mở:** Không chứa bí mật, không chạy vào runtime ứng dụng và mức độ rủi ro Thấp; giữ nguyên để tránh chỉnh sửa ngoài phạm vi chức năng trong giai đoạn đóng gói đồ án.
   - **Hướng xử lý đề xuất:** Rà soát gộp `src/theme/ThemeContext.js` sang `src/context/ThemeContext.js` và cân nhắc loại khỏi release production ở bản bảo trì tiếp theo.

