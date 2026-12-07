# Coffee Shop Management System — Backend & Web Admin (Laravel)

Hệ thống Quản lý Quán Cà phê (Laravel 11+ / Sanctum / MySQL `ltapp` + React Native Expo POS).

## 1. Khởi chạy nhanh

```bash
cd backend-admin
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000
```

- **Web Admin:** `http://127.0.0.1:8000/project/login`
  - Tài khoản Admin: `admin@coffee.test` / `Admin@123`
- **Mobile App (Nhân viên phục vụ):**
  - Tài khoản Staff 1: `staff1@coffee.test` / `Staff@123`
  - Tài khoản Staff 2: `staff2@coffee.test` / `Staff@123`
- **Chạy kiểm thử tự động (PHPUnit):**
  ```bash
  php artisan test
  ```

## 2. Cấu trúc 10 Bảng Cơ sở dữ liệu (`ltapp.sql`)

1. `users`: Tài khoản `admin` và `staff` (`active` / `locked`).
2. `categories`: 4 danh mục (`Cà phê`, `Trà trái cây`, `Sinh tố`, `Bánh ngọt`).
3. `products`: 15 món đồ uống mẫu (có 1 món `out_of_stock`), lưu `image_path` tương đối.
4. `dining_tables`: 10 bàn ăn từ Bàn 1 đến Bàn 10 (`empty` / `occupied`).
5. `customers`: 5 khách hàng thành viên mẫu kèm điểm tích lũy (`points` — chỉ Admin được sửa trực tiếp).
6. `orders`: Đơn hàng tại bàn (`order_code` dạng `HDYYYYMMDD-XXXX`, `final_amount >= 0`).
7. `order_items`: Chi tiết món đã gọi, số lượng, đơn giá, thành tiền, ghi chú.
8. `payments`: Hóa đơn thanh toán (`cash` / `transfer` / `card`), tiền khách đưa, tiền thối.
9. `reservations`: Lịch đặt bàn trước (khi chuyển sang `completed` tự động mở bàn `occupied` và tạo `Order` mới).
10. `personal_access_tokens`: Token đăng nhập Laravel Sanctum.

## 3. Danh sách REST API chính (`/api/*`)

- `POST /api/auth/login` — Đăng nhập nhận Sanctum Token (Không có route tự đăng ký `register`).
- `POST /api/auth/logout` — Đăng xuất thu hồi token hiện tại.
- `GET /api/me`, `PUT /api/me`, `PUT /api/me/password` — Xem hồ sơ & đổi mật khẩu nhân viên.
- `GET /api/categories`, `GET /api/products` — Danh mục & Thực đơn (trả về `image_path` tương đối + `has_image`).
- `GET /api/tables` — Sơ đồ bàn kèm trạng thái và đơn hàng `pending` hiện tại.
- `POST /api/orders` — Mở bàn mới.
- `GET /api/orders/{id}` — Chi tiết đơn hàng của bàn.
- `POST /api/orders/{id}/items` — Thêm món vào đơn (tự cộng dồn nếu trùng món và cùng ghi chú).
- `PATCH /api/orders/{id}/items/{item_id}` — Sửa số lượng / ghi chú món.
- `DELETE /api/orders/{id}/items/{item_id}` — Xóa món khỏi đơn.
- `PUT /api/orders/{id}/customer` — Gắn/gỡ khách hàng thành viên & áp dụng điểm giảm giá (tối đa 50% hóa đơn).
- `POST /api/orders/{id}/transfer` — Chuyển bàn.
- `POST /api/orders/{id}/cancel` — Hủy đơn hàng.
- `POST /api/orders/{id}/pay` — Xác nhận thanh toán, tích điểm & giải phóng bàn.
- `GET /api/customers?phone=`, `POST /api/customers`, `PUT /api/customers/{id}` — Quản lý khách hàng thành viên (chặn `403` nếu Staff cố tình sửa trường `points`).
- `GET /api/reservations`, `POST /api/reservations`, `PATCH /api/reservations/{id}/status` — Quản lý đặt bàn.
- `GET /api/history/today` — Doanh thu và danh sách đơn hàng trong ngày của nhân viên đang đăng nhập.
