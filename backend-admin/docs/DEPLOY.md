# Hướng dẫn Triển khai Docker & Biên dịch APK (Coffee Shop Management System)

Tài liệu này hướng dẫn đóng gói hệ thống **Backend + Web Admin (`backend-admin/`)** bằng Docker Compose và quy trình biên dịch ứng dụng di động **React Native Expo (`mobile-app/`)** ra tệp `.apk` hỗ trợ đổi địa chỉ IP động (`@coffee/server_url`) khi demo qua mạng LAN / Điểm phát sóng (Hotspot).

---

## 1. Triển khai Backend & Web Admin bằng Docker

### 1.1. Các bước khởi chạy trên máy sạch

```bash
cd backend-admin
cp .env.docker.example .env
php artisan key:generate --show
```

Điền `APP_KEY`, `DB_PASSWORD`, `ADMIN_PASSWORD=Admin@123` vào `.env`, sau đó chạy:

```bash
docker compose up -d --build
docker compose logs -f app
```

- **Trang quản trị Web Admin:** `http://127.0.0.1:8000/project/login` (`admin@coffee.test` / `Admin@123`)
- **REST API cho Mobile POS & Khách hàng:** `http://<IP_LAN_HOAC_HOTSPOT>:8000/api`

### 1.2. Tiến trình nền Laravel Scheduler (`orders:expire-unpaid`)

- Khi khởi chạy qua Docker, tệp `docker/entrypoint.sh` tự động chạy nền tiến trình `php artisan schedule:work` để mỗi phút gọi lệnh `orders:expire-unpaid` hủy các đơn `unpaid` quá hạn 10 phút (`expires_at`), hoàn trả voucher và giải phóng bàn.
- Nếu chạy trực tiếp trên máy chủ Linux / XAMPP không dùng Docker, mở thêm 1 terminal chạy:
  ```bash
  cd backend-admin
  php artisan schedule:work
  ```
  Hoặc thêm dòng Cron chuẩn:
  ```cron
  * * * * * cd /duong/dan/backend-admin && php artisan schedule:run >> /dev/null 2>&1
  ```

---

## 2. Biên dịch file `.apk` cho Mobile App & Cấu hình IP Động

1. **Cho phép kết nối HTTP nội bộ (`usesCleartextTraffic: true`):** Đã cấu hình sẵn trong `mobile-app/app.json`.
2. **Đổi địa chỉ máy chủ động (`@coffee/server_url`):**
   - Lần đầu mở ứng dụng chưa có cấu hình trong `AsyncStorage`, ứng dụng tự động mở màn hình **Cấu hình Máy chủ Quán Cà phê**.
   - Tại màn hình **Đăng nhập (`LoginScreen`)** hoặc **Tab 5 (`ProfileScreen`)**, nhân viên có thể đổi IP máy chủ và bấm **Kiểm tra kết nối**.
3. **Đồng bộ động URL ảnh đồ uống:** API trả về `image_path` tương đối (`products/xxx.jpg`) và `has_image` (`boolean`); Mobile App tự ghép `http://${server_ip}/storage/${item.image_path}`.

```bash
cd mobile-app
npx eas-cli@latest login
npx eas-cli@latest build -p android --profile preview
```
