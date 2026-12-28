# Hướng dẫn Demo 5 Phút & Chuẩn bị Nộp Bài (v1.0.0)

Tài liệu này dùng cho buổi demo trực tiếp và hoàn thiện hồ sơ nộp môn **Lập trình ứng dụng** — hệ thống **Coffee Shop QR POS & Loyalty** (Web Portal Laravel 13 + Mobile App Expo SDK 58 + Docker Compose).

> **Lưu ý hạ tầng:** File dùng cho demo là `docker-compose.yml` ở **thư mục gốc repo** (`laptrinhungdung/docker-compose.yml`). File `backend-admin/docker-compose.yml` chỉ dành cho triển khai Backend đơn lẻ với MariaDB `10.11` và tự cấu hình `.env`.

---

## 1. Tài khoản Kiểm thử (Seed sẵn khi khởi chạy Docker)

| Phân hệ | Vai trò | Tài khoản | Mật khẩu | Đường dẫn / Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Web Admin** | Quản trị viên (`admin`) | `admin@coffee.test` | `Admin@123` | `http://127.0.0.1:8000/project/login` |
| **Web Pha chế** | Thu ngân / Pha chế (`staff`) | `staff1@coffee.test` | `Staff@123` | Vào thẳng `/project/barista`, dùng được `/project/pos`, `/project/tables` |
| **Web Thu ngân 2** | Thu ngân (`staff`) | `staff2@coffee.test` | `Staff@123` | Tài khoản nhân viên thứ hai |
| **Mobile App** | Khách hàng (Hạng Bạc) | `0912345678` | `123456` | Sẵn **120 điểm** tích lũy |
| **Mobile App** | Khách hàng (Hạng Đồng) | `0901234567` | `123456` | Sẵn **50 điểm** tích lũy |

---

## 2. Checklist Bắt buộc Trước Giờ Demo

Kiểm tra lần lượt từng mục sau **trước khi bắt đầu chấm bài ít nhất 15 phút**:

- [ ] **Reset dữ liệu sạch & build lại Docker (nếu cần môi trường trắng):**
  ```bash
  docker compose down -v && docker compose up -d --build
  ```
- [ ] **Chờ toàn bộ container đạt trạng thái `healthy`:** chạy `docker compose ps` kiểm tra `app` (`:8000`) và `db` (`:3307`) đều `healthy`, `GET http://127.0.0.1:8000/api/ping` trả HTTP `200`.
- [ ] **Kiểm tra dữ liệu seed đầy đủ:** có đủ 50 món (7 danh mục) kèm ảnh hiển thị (26 ảnh 600×600 JPEG không lỗi 404), các nhóm tùy chọn theo từng nhóm đồ uống, 4 voucher mẫu (`GIAM15K`, `GIAM25PT`, `FREE_CFSD`, `FREE_TDCS`), 10 bàn có mã QR và tài khoản seed.
- [ ] **Điện thoại thật và máy tính demo cùng mạng Wi-Fi / LAN:** tránh dùng Wi-Fi khách (Guest Wi-Fi) có bật AP Isolation chặn giao tiếp giữa hai thiết bị.
- [ ] **Mở cổng `8000` trên firewall máy chạy Docker:**
  - Linux (`ufw`): `sudo ufw allow 8000/tcp`
  - Windows Firewall: mở Inbound Rule TCP port `8000` (hoặc tạm cho phép Private network).
- [ ] **Nhập đúng IP LAN vào Mobile App:** mở màn hình `Cấu hình máy chủ` (`ServerConfigScreen`), nhập `http://<IP_LAN>:8000`, bấm **Kiểm tra kết nối** cho đến khi báo thành công (`GET /api/ping`).
- [ ] **Quyết định trạng thái `auto_approve_demo` tại `/project/bank-settings`:**
  - Mặc định hệ thống **tắt (`false`)** để thu ngân tự bấm duyệt thanh toán VietQR trên `/project/barista`.
  - Nếu bật để demo duyệt nhanh không cần bấm tay ở Web, chú ý banner cảnh báo đang hiển thị toàn Web Portal và **phải tắt lại ngay sau khi kết thúc phần demo**.
- [ ] **Kiểm tra pin & đồng hồ hệ thống:** sạc pin đầy cho điện thoại và laptop; kiểm tra giờ hệ thống trên máy chủ (`date`) khớp giờ hiện tại (`Asia/Ho_Chi_Minh`) để bộ đếm ngược `expires_at` (10 phút VietQR / 60 phút tiền mặt) hiển thị chính xác.

---

## 3. Kịch bản Demo Chuẩn (5 Phút)

Trình tự dưới đây khớp 100% với luồng nghiệp vụ và các tính năng đã kiểm thử trong repo:

| Bước | Thời lượng | Thao tác thực hiện | Điểm nhấn cần chỉ cho Giảng viên |
| :---: | :---: | :--- | :--- |
| **1** | ~20s | Chạy `docker compose up -d` (hoặc `docker compose ps` nếu đã khởi động trước) từ thư mục gốc `laptrinhungdung/`. | Tự động build PHP 8.5 + Apache + MySQL 8.0, tự migrate 25 file migration, seed dữ liệu & ảnh, chạy nền `artisan schedule:work`. |
| **2** | ~15s | Mở trình duyệt `http://127.0.0.1:8000/project/login`. Đăng nhập `admin@coffee.test` (hoặc mở 2 tab: 1 tab `admin`, 1 tab ẩn danh `staff1`). | Phân quyền rõ ràng (`admin` thấy toàn bộ menu kể cả Báo cáo & Audit Log; `staff` vào thẳng `/project/barista` và bị chặn `403` nếu vào trang quản trị). |
| **3** | ~20s | Xem `/project/products` (50 món trên 7 danh mục + nhóm tùy chọn Size/Đường/Đá/Topping) và mở `/menu` (bản thực đơn công khai tại quầy + nút In A4). | Giá gốc, phụ phí tùy chọn lưu trong DB; khi in A4 tự bung đủ danh mục có ảnh và nhãn `TẠM HẾT` đọc rõ kể cả in đen trắng. |
| **4** | ~15s | Mở Mobile App trên điện thoại (hoặc APK `preview`). Đã trỏ sẵn `http://<IP_LAN>:8000` -> đăng nhập `0912345678` / `123456`. | Lưu Bearer Token qua `expo-secure-store`, hiển thị hạng **Bạc (x1.2)** và **120 điểm** ở `HomeScreen`. |
| **5** | ~15s | Bấm **Quét QR bàn** để quét mã QR của Bàn 1 trên `/project/tables` (hoặc chọn tab **Mang đi** `takeaway`). | Nhận diện payload `COFFEE_QR\|...` gắn bàn vào phiên gọi món; có chế độ **Mang đi** không cần QR. |
| **6** | ~25s | Chọn 1–2 món, chọn Size L + Topping + ghi chú -> thêm vào Giỏ hàng -> vào `CartScreen`, áp dụng voucher (ví dụ `GIAM15K` hoặc đổi trước từ `RewardsScreen`). | Giỏ hàng gộp dòng khi trùng món + tùy chọn + ghi chú; gửi kèm header `Idempotency-Key` chống bấm đúp; **Backend tự tính toàn bộ tiền & giảm giá**. |
| **7** | ~20s | Chọn phương thức **VietQR** và bấm **Đặt đơn**. | Chuyển sang `PaymentQrScreen`, sinh QR VietQR đúng số tiền sau giảm + nội dung `COFFEE HD...`, đồng hồ đếm ngược theo `expires_at` server (`+07:00`). |
| **8** | ~10s | Trên Mobile App bấm nút **"Tôi đã chuyển khoản"**. | Đơn chuyển sang trạng thái chờ thu ngân đối soát (`pending_verification`). |
| **9** | ~15s | Trên Web `/project/barista` (tab `staff` hoặc `admin`), thấy đơn nhấp nháy ở cột **Chờ thu tiền** -> bấm **Xác nhận đã nhận tiền**. | Bảo vệ bởi `DB::transaction` + `lockForUpdate()`, ghi nhận thanh toán `payments`, tạo `queue_number` và đẩy đơn sang cột **Chờ pha chế**. |
| **10** | ~20s | Tại Kanban `/project/barista`, chuyển đơn **Chờ pha chế → Đang pha chế → Hoàn tất** (lưu ý polling 5 giây trên Web / 4 giây trên Mobile cập nhật gần thời gian thực). Mở thêm `/project/tables` bấm nút **Xem món** trên Bàn 1 để xem danh sách món & thời gian chờ theo `occupied_at`. | Không cần tải lại trang thủ công; trạng thái đồng bộ gần thời gian thực qua polling định kỳ. |
| **11** | ~15s | Bấm **In Bill 80mm** (`/project/orders/{id}/print`) và **In Tem dán ly 50x30mm** (`/project/orders/{id}/labels`). | Hóa đơn giữ nguyên snapshot tùy chọn (`order_item_options`) và ghi chú dù sau này menu có đổi giá. |
| **12** | ~15s | Quay lại Mobile App (`HomeScreen` -> `PointHistoryScreen`). | Số điểm khả dụng & điểm xét hạng tự động tăng đúng hệ số hạng (hạng Bạc `x1.2`), có dòng ghi trong sổ cái `point_transactions`. |
| **13** | ~25s | Trên Web (`staff` hoặc `admin`), chọn đơn vừa hoàn tất bấm **Hoàn tiền**, nhập lý do rõ ràng, xác nhận đúng mã đơn & số tiền. | Ghi bảng `refunds`, thu hồi điểm đã cộng (chặn không để số dư điểm bị âm), hoàn lại voucher vào ví nếu đơn chưa sử dụng hết, ghi `audit_logs`. |
| **14** | ~20s | Tab `admin` vào **Báo cáo doanh thu** (`/project/reports`), lọc theo hôm nay/phương thức thanh toán, chỉ biểu đồ Chart.js cục bộ và bấm **Xuất CSV**. | Chứng minh đơn vừa **Hoàn tiền** không được tính vào doanh thu (`Order::scopeRevenueEligible`); Chart.js chạy offline không cần CDN; file CSV có UTF-8 BOM mở chuẩn tiếng Việt trong Excel & chống CSV injection. |
| **15** | ~15s | Tab `admin` vào **Nhật ký hệ thống** (`/project/audit-logs`). | Thấy đầy đủ 2 dòng log mới cho **Hoàn tiền** và **Xuất báo cáo CSV** (ai làm, khi nào, chi tiết trước/sau), chỉ đọc hoàn toàn (không có nút sửa/xóa). |
| **16** | ~30s | Tại `/project/customers`, admin bấm **Cấp MK tạm** cho khách `0912345678` -> sao chép mật khẩu hiện **1 lần duy nhất** -> trên Mobile App đăng nhập bằng MK tạm. | Hệ thống thu hồi mọi token cũ, trả HTTP `428` (`password_change_required`) ép chuyển thẳng sang `ChangePasswordScreen` -> khách đổi sang MK mới rồi mới vào lại được app. |

*(Lưu ý sau bước 16: nếu đổi mật khẩu tài khoản seed trong lúc demo, ghi nhớ MK mới hoặc chạy lại seeder nếu còn lượt chấm tiếp theo.)*

---

## 4. Phương án Dự phòng Sự cố khi Demo

| Tình huống rủi ro | Phương án xử lý ngay lập tức |
| :--- | :--- |
| **Mạng Wi-Fi trường chặn kết nối LAN giữa điện thoại và laptop** | Mở HTTPS Tunnel (ví dụ Cloudflare Tunnel `cloudflared tunnel --url http://localhost:8000` hoặc ngrok), đặt `TRUSTED_PROXIES=*` trong `.env` và dán URL `https://...` vào `ServerConfigScreen` trên điện thoại. |
| **Mất kết nối Internet hoàn toàn tại phòng thi** | Phát Wi-Fi Hotspot trực tiếp từ điện thoại cho laptop bắt chung mạng LAN. Lúc này:<br/>- **Biểu đồ Web Admin/Reports:** vẫn chạy bình thường vì `Chart.js` đã đóng gói cục bộ.<br/>- **VietQR online (`img.vietqr.io`):** nếu không tải được ảnh QR từ ngân hàng, chuyển đơn sang phương thức **Tiền mặt tại quầy** hoặc tạo đơn qua **POS (`/project/pos`)**. |
| **Điện thoại thật hết pin / lỗi cáp / quên cài `.apk`** | Khởi động **Android Emulator** trên laptop (`npm run android` hoặc chạy `.apk` trên emulator), chọn nhanh chip `http://10.0.2.2:8000` trong `ServerConfigScreen`. |
| **Lỗi máy đột xuất không demo trực tiếp được** | Mở **Video demo quay sẵn** + bộ **11 ảnh chụp màn hình** trong `docs/screenshots/`. |

- `TODO(nhóm)`: Quay 1 video demo dự phòng (độ phân giải >= 1080p, chạy đủ 16 bước trên) lưu ngoài repo hoặc đính kèm link Drive trước ngày chấm.
- `TODO(nhóm)`: Chụp đủ 11 ảnh màn hình theo [docs/screenshots/README.md](docs/screenshots/README.md) để hiển thị trong `README.md` và chèn vào báo cáo Word/PDF.

---

## 5. Checklist Hồ sơ Nộp Môn

- [ ] Toàn bộ mã nguồn sạch trên nhánh `main` (đã có `.github/workflows/ci.yml`, `CHANGELOG.md` `v1.0.0`, `docs/` đầy đủ).
- [ ] File báo cáo đồ án hoàn chỉnh biên soạn theo dàn ý [docs/BAO_CAO_OUTLINE.md](docs/BAO_CAO_OUTLINE.md) (điền đủ mọi mục `TODO(nhóm)`).
- [ ] Bảng kết quả kiểm thử thủ công & ngày/người thực hiện đã điền đầy đủ trong [docs/TEST_CASES.md](docs/TEST_CASES.md).
- [ ] File `.apk` Android bản `preview` build từ `mobile-app` và đính kèm GitHub Release **`v1.0.0`** theo [docs/BUILD_APK.md](docs/BUILD_APK.md).
- [ ] Điền thông tin thành viên nhóm, MSSV, giảng viên hướng dẫn trong [README.md](README.md).
