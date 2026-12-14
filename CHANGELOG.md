# Changelog — Coffee Shop QR POS & Loyalty

Tài liệu ghi nhận các mốc phát triển chính theo chuẩn [Keep a Changelog](https://keepachangelog.com/vi/1.0.0/).

## [1.0.0] - TODO(nhóm): YYYY-MM-DD

> **Phiên bản phát hành nộp môn chính thức (`v1.0.0`)** tổng hợp toàn bộ Giai đoạn 0–5 trên nền tảng đã xây dựng ở các mốc nội bộ `[2.0.0]` và `[2.1.0]` bên dưới.

### Added
- **Giai đoạn 5 (Hoàn thiện Hồ sơ Nộp bài & Phát hành `v1.0.0`):**
  - Đồng bộ ràng buộc PHP `^8.4.1` trong `backend-admin/composer.json` khớp `composer.lock`, CI PHP `8.5` và Expo SDK 58 Node LTS `engines.node`.
  - Đồng bộ toàn bộ số liệu kiểm chứng (`14` màn hình Mobile, `25` migrations / `24` bảng, `20` endpoint Mobile trong `docs/openapi.yaml`, `92` route `/project/*`, `51` route `/api/*`, `110` test Backend / `8` test Mobile), phân biệt rõ `docker-compose.yml` gốc (dùng demo) vs `backend-admin/docker-compose.yml`, và thay thế cụm *"Real-time"* bằng *"gần thời gian thực (polling)"*.
  - Viết lại [HUONG_DAN_DEMO_VA_NOP_BAI.md](HUONG_DAN_DEMO_VA_NOP_BAI.md) với kịch bản demo 5 phút (16 bước), checklist kiểm tra trước giờ chấm và phương án dự phòng sự cố mạng/thiết bị.
  - Bổ sung [docs/BAO_CAO_OUTLINE.md](docs/BAO_CAO_OUTLINE.md) (khung báo cáo 8 chương + phụ lục ánh xạ trực tiếp tới các tài liệu `docs/*.md`, đánh dấu `TODO(nhóm)` rõ ràng) và [docs/BUILD_APK.md](docs/BUILD_APK.md) (hướng dẫn EAS Build Android `preview` `.apk` & phát hành GitHub Release `v1.0.0`).
- **Giai đoạn 4 (CI & Kiểm thử Mobile Jest):**
  - Thiết lập GitHub Actions CI ([.github/workflows/ci.yml](.github/workflows/ci.yml)) chạy trên `push`/`pull_request` vào `main`: job Backend (`PHP 8.5` + service `mysql:8.0` healthcheck + cache Composer + `php artisan test`) và job Mobile (`Node LTS` + `npm ci` + `npm run lint` + `npm test`).
  - Cấu hình `jest-expo` + `@testing-library/react-native` qua `npx expo install` trong `mobile-app/` và viết 3 unit test suites (8 tests): `CartContext.test.js` (gộp dòng & tính tiền), `utils.test.js` (`normalizeServerUrl`, `formatVnd`, `generateIdempotencyKey`), `apiInterceptor.test.js` (mock axios kiểm tra `428` không đăng xuất vs `401`/`403`).
  - Bổ sung [docs/TEST_CASES.md](docs/TEST_CASES.md) gồm bảng kịch bản E2E thủ công (để trống cột kết quả thực tế cho nhóm tự điền) và bảng ánh xạ tên hàm test tự động thực tế.
  - Bổ sung `audit_logs.actor_name` snapshot (giữ nguyên tên người thực hiện khi tài khoản bị xóa), log `option.price_updated` khi sửa phụ phí tùy chọn, và 4 test backend cho POS API trong báo cáo, ranh giới `orders:expire-unpaid`, giữ log khi xóa user và đổi phụ phí tùy chọn (nâng tổng lên **110 tests / 2.088 assertions**).
- **Giai đoạn 3.5 (Audit Log quản trị bất biến):**
  - Bổ sung ghi nhận nhật ký nguyên tử trong cùng `DB::transaction` cho toàn bộ các thao tác nhạy cảm: đổi giá món (`product.price_updated`), sửa/xóa voucher (`voucher.updated`, `voucher.deleted`), chỉnh điểm thủ công (`customer.points_adjusted`), hoàn tiền (`order.refunded`), khóa/mở khóa khách & nhân viên (`customer.lock_toggled`, `user.lock_toggled`), cấp mật khẩu tạm (`customer.temporary_password_issued`), cập nhật cấu hình ngân hàng / `auto_approve_demo` (`bank_setting.updated`), và xuất báo cáo (`report.exported`).
  - Nâng cấp `AuditLogService` tự động lọc đệ quy các khóa nhạy cảm (`password`, `token`, `hash`, `secret`, `account_no`...) và che bớt số tài khoản (`AuditLogService::maskAccountNumber()`, giữ tối đa 4 chữ số cuối).
  - Xây dựng trang xem nhật ký chỉ đọc `/project/audit-logs` (`AuditLogController`, chỉ `admin`, `staff` nhận `403`, không có route/nút sửa hoặc xóa): lọc theo khoảng ngày (`Asia/Ho_Chi_Minh`), hành động, người thực hiện và phân trang 20 bản ghi/trang kèm hiển thị giá trị cũ/mới tiếng Việt dễ đọc.
  - Bổ sung bộ kiểm thử `Stage3AuditLogTest` (4 tests / 71 assertions) và siết `Order::scopeRevenueEligible()` chỉ tính đơn `payment_status = 'paid'` & `status != 'cancelled'` (cùng test chân trị trạng thái + xác minh `expires_at` ISO 8601 `+07:00`).
- **Giai đoạn 3.4 (Báo cáo Quản trị & Xuất CSV an toàn):**
  - Chuẩn hóa múi giờ ứng dụng mặc định sang `Asia/Ho_Chi_Minh` (`APP_TIMEZONE` trong `config/app.php`, `.env.example`, `docker-compose.yml`), thêm chỉ mục báo cáo cho `orders` (`idx_orders_report_filter`) và `order_items` (`idx_order_items_order_product`).
  - Thống nhất định nghĩa doanh thu giữa Dashboard và Báo cáo qua `Order::scopeRevenueEligible()` (chỉ tính đơn `payment_status = 'paid'` và `status != 'cancelled'`, loại trừ `unpaid`, `pending_verification`, `cancelled`, `refunded`; dùng tổng tiền snapshot đã lưu trên đơn).
  - Xây dựng trang `/project/reports` (`ReportController`, `ReportFilterRequest`, `ReportService`, chỉ `admin`, `staff` nhận `403`): lọc khoảng ngày tối đa 366 ngày, phương thức thanh toán, loại đơn; thống kê KPI, Top món bán chạy (giữ cả món đã xóa mềm `SoftDeletes`), doanh thu theo ngày và theo khung giờ `00:00`–`23:00` bằng SQL `GROUP BY` theo múi giờ `Asia/Ho_Chi_Minh`.
  - Đóng gói Chart.js `4.4.1` cục bộ tại `backend-admin/public/js/vendor/chart.umd.min.js` phục vụ biểu đồ offline trên cả Dashboard và `/project/reports`.
  - Xuất báo cáo CSV UTF-8 có BOM (`GET /project/reports/export`), chống CSV injection cho các ô bắt đầu bằng `=`, `+`, `-`, `@`, `\t`, `\r` và tự động ghi vết vào `audit_logs` (`action = report.exported`).
  - Bổ sung bộ test `Stage3ReportsTest` (5 tests / 66 assertions) kiểm chứng phân quyền `staff 403`, loại trừ đơn không hợp lệ, snapshot, múi giờ `23:59`/`00:00`, UTF-8 BOM + chống injection và Chart.js offline.
- **Giai đoạn 3.1 (Đổi mật khẩu & Quên mật khẩu — Cấp mật khẩu tạm):**
  - Thêm cột `customers.must_change_password` (không nằm trong `$fillable`, cập nhật qua `forceFill()`) và bảng `audit_logs` dùng chung (`AuditLog`, `AuditLogService`).
  - Endpoint `POST /api/customer/change-password` (`throttle:5,1`, `ChangeCustomerPasswordRequest`, `CustomerPasswordService`): kiểm tra mật khẩu hiện tại, gỡ cờ `must_change_password`, giữ nguyên token hiện tại và thu hồi toàn bộ Sanctum token ở thiết bị khác.
  - Middleware `EnsureCustomerPasswordChanged` (`customer.password_changed`): trả HTTP `428 Precondition Required` (`code: password_change_required`) cho mọi API nghiệp vụ khi `must_change_password = true`, đồng thời vẫn cho phép `GET /api/ping`, `GET /api/customer/profile`, `POST /api/customer/change-password` và `POST /api/customer/logout`.
  - Web Admin `/project/customers`: nút **Cấp MK tạm** (`POST /project/customers/{id}/temporary-password`, chỉ Admin) sinh mật khẩu ngẫu nhiên an toàn hiển thị **1 lần duy nhất** trên modal (`Cache-Control: no-store`, không lưu session flash/log/audit), thu hồi toàn bộ token của khách và ghi vết vào `audit_logs`.
  - Mobile App: thêm `ChangePasswordScreen` (hỗ trợ cả chế độ tự nguyện từ Hồ sơ & chế độ bắt buộc không cho quay lại), interceptor HTTP `428` không tự đăng xuất trong `api.js` & `AuthContext.js`.
  - Bộ kiểm thử `Stage3PasswordManagementTest` (6 tests / 85 assertions), kiểm chứng thu hồi token thật với `forgetGuards()`, rate limit `5/phút`, chặn `428` và phân quyền `staff`/`admin`.
- **Giai đoạn 0 & 1:** Báo cáo kiểm toán `docs/AUDIT.md`, bộ sơ đồ Mermaid (`docs/ERD.md`, `docs/USE_CASES.md`, `docs/SEQUENCES.md`, `docs/ARCHITECTURE.md`, `docs/PERMISSIONS.md`), đặc tả `docs/openapi.yaml`, `LICENSE` (MIT), `.gitignore` tổng, `docs/screenshots/README.md`, `docs/legacy-sql/README.md`.
- **Giai đoạn 2 (Bảo mật & Production):**
  - Giới hạn tần suất (`throttle`) cho `/api/customer/login`, `/api/customer/register`, `/api/auth/login`, `redeem`, `confirm-transfer`, `POST /api/customer/orders` và hỗ trợ `TRUSTED_PROXIES` (`config/trustedproxy.php`).
  - Đặt thời hạn Sanctum Bearer Token (`SANCTUM_EXPIRATION=10080` — 7 ngày) và publish `config/cors.php` (`CORS_ALLOWED_ORIGINS`).
  - Cơ chế `Idempotency-Key` lưu bảng `customer_idempotency_keys` (chỉ lưu phản hồi `2xx`, giải phóng key khi lỗi `4xx/5xx`, dọn định kỳ lúc 03:00 bằng `idempotency:prune`), đồng bộ gửi UUID từ Mobile (`CartScreen`, `RewardsScreen`) và giữ nguyên khi retry.
  - Tạo `mobile-app/app.config.js` & cập nhật `eas.json` theo `APP_VARIANT` (tắt `usesCleartextTraffic` ở `production`, giữ `true` ở `preview`/`development`), ẩn/hiện tài khoản demo theo `EXPO_PUBLIC_SHOW_DEMO_LOGIN` và `CAFE_SHOW_DEMO_LOGIN`.
  - Bổ sung `.env.example` ở gốc, `app.healthcheck` (`/up`), bộ test `Stage2SecurityAndProductionTest` (10 tests).

### Changed / Fixed
- `DashboardController` loại bỏ tường minh các đơn `payment_status = 'refunded'` khỏi KPI hôm nay và biểu đồ 7 ngày.
- Hiển thị banner cảnh báo toàn Web Portal (`admin/layouts/app.blade.php`) khi `auto_approve_demo = true`.
- Sửa `db.healthcheck` trong `docker-compose.yml` dùng đúng `$MYSQL_USER` / `$MYSQL_PASSWORD` và bổ sung `.gitattributes` chuẩn hóa LF (`* text=auto eol=lf`).

### Removed
- Dọn các file placeholder thừa từ đề tài cũ (`exercise-placeholder.svg`, `exercise-placeholder.png`, `seed-images/exercises/.gitkeep`).

---

## [2.1.0] - 2026-12-07
### Added
- **Bán tại quầy POS (`/project/pos`):** Lập đơn tại bàn/mang đi cho nhân viên & admin, tìm khách thành viên theo SĐT, tính tiền thối/VietQR, chống bấm đúp theo `client_request_id`.
- **Thực đơn công khai tại quầy (`/menu`):** Tự động đồng bộ DB, gộp phụ phí theo danh mục khi giống nhau và hỗ trợ chế độ In A4 / Xuất PDF.
- **Theo dõi phiên bàn (`occupied_at`) & Modal Xem món (`/project/tables`):** Ghi nhận mốc khách ngồi để tránh trả bàn nhầm và nhấn trực tiếp nút **Xem món** / thẻ bàn để xem danh sách món đang gọi & thời gian chờ.
- **Đóng gói Docker không phụ thuộc file SQL:** Khởi tạo DB trống qua `migrate --force` + `db:seed --force` + tự khôi phục 15 ảnh sản phẩm mẫu nếu thiếu.

### Fixed
- Ngăn trả bàn trống sớm khi bàn vẫn còn đơn hoàn tất trong phiên hiện tại.
- Bổ sung modal xác nhận hoàn tiền hiển thị rõ mã đơn, số tiền và lý do bắt buộc trên `/project/barista`.
- Khắc phục tràn thanh điều hướng Web Admin làm ẩn nút Đăng xuất và ẩn chuỗi token QR thô trên thẻ bàn.

---

## [2.0.0] - 2026-11-30
### Added
- **Mobile App Khách hàng (`mobile-app/`):** Expo SDK 58 với 13 màn hình, Dynamic-IP (`ServerConfigScreen`), quét QR bàn, tùy chọn món động (Size/Đường/Đá/Topping), giỏ hàng gộp dòng, VietQR chuẩn Napas, ví Voucher & Sổ điểm, Dark Mode.
- **Hệ thống Loyalty & Voucher (`LoyaltyService`):** 3 hạng thành viên (**Đồng / Bạc / Vàng**), giao dịch điểm nguyên tử trong `DB::transaction` + `lockForUpdate()`, tự động tặng voucher sinh nhật.
- **Web Admin & Barista Kanban (`/project/*`):** Dashboard 7 ngày (Chart.js), Kanban 4 cột gần thời gian thực (polling 5 giây), in bill nhiệt 80mm & tem dán ly 50x30mm, gợi ý tạo món thông minh, `SoftDeletes` + `active_key` cho 4 module cốt lõi.
