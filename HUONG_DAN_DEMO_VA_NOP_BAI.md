# HƯỚNG DẪN CHẠY DỰ ÁN, ĐÓNG GÓI DOCKER, BUILD `.APK` & KỊCH BẢN DEMO NGHIỆM THU

**Đề tài:** Hệ thống Quản lý Quán Cà phê v2 — **Khách hàng Quét QR Đặt món Trả trước (VietQR) • Tích điểm Đổi Voucher/Món Free • Màn hình Pha chế Real-time & In Bill 80mm**

---

## 1. Danh sách Tài khoản Kiểm thử (Đã Seed sẵn trong `ltapp_v2.sql` & `DatabaseSeeder`)

| Phân hệ | Vai trò | Tài khoản đăng nhập | Mật khẩu | Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Web Admin** (`/project/login`) | Quản trị viên (`admin`) | `admin@coffee.test` | `Admin@123` | Toàn quyền: Dashboard, Thực đơn, Voucher, Cấu hình VietQR, Nhân sự, Bàn QR, Pha chế |
| **Web Pha chế** (`/project/login`) | Pha chế / Thu ngân (`staff`) | `staff1@coffee.test` | `Staff@123` | Chuyển thẳng vào Màn hình Kanban Pha chế `/project/barista` & In QR/Bill 80mm |
| **Mobile App** (Khách hàng) | Thành viên VIP | `0912345678` | `123456` | Sẵn **120 điểm** (đủ đổi Món Free 0đ & mọi loại Voucher) |
| **Mobile App** (Khách hàng) | Thành viên | `0901234567` | `123456` | Sẵn **50 điểm** (có nút chọn nhanh ngay trên màn hình Đăng nhập App) |

---

## 2. Cách Khởi chạy Hệ thống

### Cách A: Chạy nhanh bằng Docker Compose (Khuyên dùng để đạt điểm tối đa Đóng gói)
Tại thư mục gốc dự án (`~/laptrinhungdung`):
```bash
# Tự động build PHP-Apache (cổng 8000) + MySQL 8.0 (cổng 3307), khởi tạo từ DB trống rồi tự migrate & db:seed đầy đủ dữ liệu + 15 ảnh món
# Không cần tạo .env thủ công: APP_KEY và DB_* lấy từ biến môi trường mặc định trong docker-compose.yml
docker compose up -d --build

# Xem trạng thái khởi chạy
docker compose logs -f app

# Kiểm tra danh sách lệnh định kỳ & xem log Laravel Scheduler chạy mỗi phút trong Docker
docker compose exec app php artisan schedule:list
docker compose exec app tail -f /var/www/html/storage/logs/scheduler.log
```
- **Web Admin & Pha chế:** `http://127.0.0.1:8000/project/login`
- **API Ping kiểm tra kết nối:** `http://127.0.0.1:8000/api/ping`

### Cách B: Chạy trực tiếp trên máy Local / XAMPP
```bash
# 1. Khởi chạy Backend Laravel lắng nghe toàn mạng LAN
cd backend-admin
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8000

# 2. Khởi chạy Mobile App Expo (mở terminal mới)
cd mobile-app
npm install
npx expo start -c
```

### Cách lấy Địa chỉ IP LAN của máy tính để nhập vào Mobile App
- **Trên Linux:** `ip -4 addr show | grep inet` (ví dụ `192.168.1.50` -> nhập `http://192.168.1.50:8000` vào App).
- **Trên Windows:** `ipconfig` (lấy `IPv4 Address` của Wi-Fi).
- *Lưu ý:* Nếu chạy trên máy ảo Android Emulator cùng máy tính, có thể chọn nhanh chip `http://10.0.2.2:8000` ngay trên màn hình Cấu hình Máy chủ của App.

---

## 3. Lệnh Build File Cài đặt `.apk` cho Android

Dự án đã cấu hình sẵn `usesCleartextTraffic: true` (cho phép kết nối HTTP IP LAN nội bộ khi chấm đồ án) và quyền `CAMERA` trong `mobile-app/app.json`, cùng profile `preview` xuất trực tiếp `.apk` trong `mobile-app/eas.json`:

```bash
cd mobile-app

# 1. Đăng nhập tài khoản Expo
npx eas-cli@latest login

# 2. Build file .apk cài trực tiếp lên điện thoại Android
npx eas build -p android --profile preview
```

---

## 4. Kịch bản Demo 5 Phút Ăn trọn Điểm +1 (VietQR + Loyalty + Barista Real-time)

1. **Bước 1 — Cấu hình Ngân hàng VietQR thật (30 giây):**
   - Đăng nhập Web Admin (`admin@coffee.test` / `Admin@123`) -> vào menu **VietQR Bank** (`/project/bank-settings`).
   - Chọn Ngân hàng, nhập Số tài khoản thật của bạn để xem **Live Preview VietQR 50.000đ** cập nhật tức thì (có thể bật công tắc *Chế độ Demo tự động duyệt* nếu muốn duyệt 1 chạm).
   - Vào menu **Bàn & Mã QR** (`/project/tables`) -> mở **In thẻ QR** của **Bàn số 1** trên màn hình laptop.

2. **Bước 2 — Khách hàng Quét QR Bàn & Đổi điểm nhận Voucher (1 phút):**
   - Mở App **Coffee QR Order** trên điện thoại -> nhập IP LAN máy tính -> bấm **Kiểm tra kết nối** -> **Lưu & Tiếp tục**.
   - Chạm nút điền nhanh tài khoản `0912345678` (120 điểm) -> **Đăng nhập**.
   - Bấm **QUÉT MÃ QR TẠI BÀN** -> đưa camera quét thẳng mã QR của **Bàn số 1** trên màn hình laptop (hoặc chọn *Bàn 1* nếu dùng máy ảo).
   - Sang tab **Đổi quà** -> đổi gói `GIAM15K` (15 điểm) -> bấm **Áp dụng ngay vào Giỏ hàng**.

3. **Bước 3 — Chọn Tùy chọn món (Size, Đường, Đá, Topping), Ghi chú & Hiển thị VietQR chuẩn Napas (1 phút):**
   - Tại tab **Thực đơn**, chạm vào *Cold Brew cam sả* -> Modal tùy chọn mở ra với nhóm **Chọn Size** (`Size L +7.000đ`), **Mức đường** (`50% đường`), **Mức đá** (`Ít đá`), **Topping thêm** (`Trân châu đen +5.000đ`, tối đa 2 topping) và cập nhật tổng tiền realtime -> thêm vào giỏ.
   - Mở **Giỏ hàng**, kiểm tra giỏ hàng chỉ gộp dòng khi cùng món + cùng bộ tùy chọn + cùng ghi chú, tự động trừ `15.000đ` Voucher -> bấm **Đặt món & Thanh toán VietQR**.
   - Màn hình `PaymentQrScreen` hiện **Mã VietQR thật** đúng số tiền sau giảm và nội dung `COFFEE HD...` (có thể mở App Ngân hàng thật quét kiểm tra tự điền chuẩn 100% số tiền & nội dung). Khách bấm **"Tôi đã chuyển khoản"**.

4. **Bước 4 — Màn hình Pha chế Real-time Duyệt tiền & In Bill Nhiệt 80mm (1.5 phút):**
   - Trên trình duyệt Web mở **Pha chế & VietQR** (`/project/barista`): thẻ đơn tự động nhảy vào **Cột 1** sau tối đa 5 giây kèm âm báo *"Ting"* và nhãn cam **"Khách báo đã CK"**.
   - Bấm **"Đã nhận tiền (Chuyển pha chế)"**:
     - Trên điện thoại khách hàng tự động bật thông báo **"Thanh toán thành công! Đã cộng +X điểm"** và chuyển sang thanh tiến trình 4 bước.
     - Trên Web, đơn nhảy sang **Cột 2 (Chờ pha chế)** hiển thị rõ từng dòng **Size L, Mức đường, Mức đá, Topping** đã chốt giá ngay dưới tên món cùng **Ghi chú in đậm màu đỏ**.
   - Bấm **"In Bill 80mm"** để trình diễn phiếu in nhiệt chuẩn khổ 80mm in đầy đủ tùy chọn món, sau đó bấm **"Bắt đầu pha chế"** -> **"Đã lên món (Hoàn tất)"** và quan sát thanh tiến trình trên App khách hàng tự động hoàn tất!

---

## 5. Các Giới hạn & Lưu ý Kỹ thuật Ghi nhận

1. **POS nội bộ nhân viên (`POST /api/orders/{id}/items`)**: Giữ nguyên giao diện API gọi món nhanh tại quầy chưa truyền `option_ids` để bảo toàn 100% tương thích ngược với bộ kiểm thử POS cũ; luồng chọn tùy chọn chi tiết (Size, Mức đường, Mức đá, Topping) đang triển khai đầy đủ trên phân hệ Khách hàng (`/api/customer/*`).
2. **Món tặng tự động của Voucher `free_item`**: Khi khách áp dụng mã `free_item` mà chưa tự thêm món đó vào giỏ, hệ thống tự động chèn 01 ly tặng `0đ` với cấu hình tùy chọn mặc định (`+0đ`). Nếu khách muốn nâng Size L hoặc thêm Topping cho ly tặng, khách chỉ cần chọn món đó kèm tùy chọn từ Thực đơn vào giỏ rồi áp mã `free_item` (hệ thống sẽ trừ đúng giá gốc món tặng, khách chỉ thanh toán phần chênh lệch Size/Topping).
3. **Nghiệp vụ Hoàn tiền (`refunds` — Giai đoạn B)**: Hệ thống ghi nhận bút toán hoàn tiền nội bộ trong CSDL (`payment_status = refunded`, thu hồi điểm đã cộng nhưng không để số dư âm, hoàn voucher về ví) để nhân viên hoàn tiền mặt hoặc chuyển khoản thủ công tại quầy; không tự động gọi API rút/chuyển tiền ngược của ngân hàng thật.
4. **Thùng rác & Xóa mềm (`SoftDeletes` — Giai đoạn TRASH)**: Các bảng `products`, `categories`, `vouchers`, `customers` sử dụng cột sinh ảo `active_key` kèm chỉ mục duy nhất có điều kiện `UNIQUE(col, active_key)` (giữ nguyên `ltapp.sql` gốc, xuất mới ra `ltapp_v3.sql`). Bản ghi đã xóa mềm không cản trở việc tạo/đăng ký lại tên hoặc SĐT mới, đồng thời mọi hóa đơn 80mm, tem dán ly 50x30mm, Kanban và lịch sử điểm cũ vẫn hiển thị đầy đủ qua `withTrashed()`.
5. **Quy trình cấp mật khẩu tạm khi khách quên mật khẩu**: Khách đến quầy đọc SĐT -> nhân viên/admin đối chiếu xác minh danh tính (họ tên, ngày sinh hoặc đơn hàng gần nhất) -> **Admin** vào `/project/customers` bấm **Cấp MK tạm** (hiển thị 1 lần duy nhất, không lưu flash/log, thu hồi toàn bộ token cũ) -> khách đăng nhập trên Mobile App và phải đổi sang mật khẩu mới ngay tại màn hình bắt buộc (chặn các API nghiệp vụ bằng HTTP `428` cho đến khi đổi xong).




