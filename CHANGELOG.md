# Changelog — Coffee Shop QR POS & Loyalty

Tài liệu ghi nhận các mốc phát triển chính theo chuẩn [Keep a Changelog](https://keepachangelog.com/vi/1.0.0/).

## [Unreleased]
### Added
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
- **Web Admin & Barista Kanban (`/project/*`):** Dashboard 7 ngày (Chart.js), Kanban 4 cột polling 5 giây, in bill nhiệt 80mm & tem dán ly 50x30mm, gợi ý tạo món thông minh, `SoftDeletes` + `active_key` cho 4 module cốt lõi.
