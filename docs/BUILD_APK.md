# Hướng dẫn Build File `.apk` Android (EAS Build) & Phát hành Release `v1.0.0`

> **Lưu ý quan trọng về phạm vi thực hiện:**
> - Quá trình build `.apk` trên Expo Application Services (EAS) và tạo GitHub Release **`v1.0.0`** được **nhóm tự thực hiện trên máy cá nhân / tài khoản Expo & GitHub của nhóm** (không chạy tự động trong GitHub Actions CI và không có file `.apk` dựng sẵn trong repo).
> - **Giới hạn nền tảng:** Hệ thống hiện **chỉ hỗ trợ build phát hành cho Android (`.apk`)**; **iOS chưa được hỗ trợ build phát hành** (chưa cấu hình chứng chỉ Apple Developer & build `.ipa`).

---

## 1. Cơ chế Cấu hình Build (`eas.json` & `app.config.js`)

Trong `mobile-app/eas.json` và `mobile-app/app.config.js`, cấu hình build được tách rõ theo biến `APP_VARIANT`:

| Profile EAS | `APP_VARIANT` | `usesCleartextTraffic` | `EXPO_PUBLIC_SHOW_DEMO_LOGIN` | Mục đích sử dụng |
| :--- | :--- | :---: | :---: | :--- |
| **`preview`** | `preview` | `true` *(cho phép HTTP)* | `true` *(hiện nút điền nhanh demo)* | **Xuất file `.apk` demo/nộp bài**, kết nối trực tiếp Backend Docker qua IP LAN (`http://192.168.x.x:8000`) |
| **`production`** | `production` | `false` *(bắt buộc HTTPS)* | `false` *(ẩn nút điền nhanh)* | Xuất `app-bundle` (`.aab`) phát hành môi trường thật qua HTTPS |

> Với buổi demo và chấm đồ án tại phòng học qua Wi-Fi/LAN nội bộ, bắt buộc build bằng profile **`preview`**.

---

## 2. Điều kiện Cần Trước khi Build

1. Đã cài đặt Node.js LTS (khớp `engines.node` của Expo SDK 58: `^22.13.0 || ^24.3.0 || ^26.0.0 || >=27.0.0`).
2. Đã cài dependencies trong `mobile-app/` (`npm ci` hoặc `npm install`).
3. Có tài khoản Expo miễn phí tại [https://expo.dev](https://expo.dev).
4. Kiểm tra mã nguồn sạch trước khi build (`npm run lint` và `npm test -- --watchAll=false` đều pass).

---

## 3. Các bước Build `.apk` Android Bằng EAS

Thực hiện tại thư mục `mobile-app/`:

```bash
cd mobile-app

# Bước 1: Đăng nhập tài khoản Expo
npx eas-cli@latest login

# Bước 2: Khởi chạy build Android bản preview (.apk)
npx eas build -p android --profile preview
```

**Lưu ý trong lần build đầu tiên:**
- Nếu EAS hỏi cấu hình project ID hoặc tạo mới **Android Keystore**, chọn **`Yes`** để EAS tự động quản lý Keystore.
- Quá trình build chạy trên cloud của Expo (thường mất 5–15 phút). Sau khi xong, terminal sẽ hiển thị **URL tải file `.apk`** và **mã QR** để tải trực tiếp về điện thoại.

---

## 4. Cài đặt & Kiểm tra Nhanh Sau khi Cài `.apk`

1. Tải file `.apk` về điện thoại Android, cấp quyền **"Cài đặt ứng dụng không rõ nguồn gốc"** khi hệ điều hành hỏi, sau đó mở ứng dụng.
2. Đảm bảo Backend Docker đang chạy (`docker compose up -d`), cổng `8000` đã mở và điện thoại dùng **cùng mạng Wi-Fi/LAN** với máy chủ.
3. Trên màn hình cấu hình máy chủ (`ServerConfigScreen`):
   - Nhập `http://<IP_LAN_MAY_CHU>:8000` (ví dụ `http://192.168.1.15:8000`).
   - Bấm **Kiểm tra kết nối** → xác nhận thông báo kết nối thành công (`GET /api/ping` trả HTTP `200`).
4. Kiểm tra nhanh các thao tác cốt lõi trên bản `.apk` mới cài:
   - [ ] Đăng nhập bằng tài khoản khách mẫu (`0912345678` / `123456`).
   - [ ] Cấp quyền **Camera** và quét thử mã QR bàn (`COFFEE_QR|...`) hoặc chọn **Mang đi**.
   - [ ] Thêm món kèm Size/Topping vào giỏ hàng, kiểm tra giá hiển thị & chuyển đổi **Sáng / Tối** trong Hồ sơ.
   - [ ] Đặt 1 đơn thử (VietQR / Tiền mặt) và kiểm tra cập nhật trạng thái đơn trên Kanban `/project/barista`.

---

## 5. Phát hành GitHub Release `v1.0.0` (Đính kèm `.apk`)

Sau khi nhóm đã `git push origin main`, kiểm tra GitHub Actions CI xanh và tải xong file `.apk` từ EAS (đổi tên gợi ý thành `coffee-qr-pos-v1.0.0-preview.apk`), thực hiện tạo Release **`v1.0.0`** bằng **một trong hai cách** sau:

### Cách A: Dùng GitHub CLI (`gh`)
```bash
# Đứng tại thư mục gốc laptrinhungdung/ sau khi đã tải file .apk
git tag -a v1.0.0 -m "Release v1.0.0 - Coffee Shop QR POS & Loyalty"
git push origin v1.0.0

gh release create v1.0.0 ./coffee-qr-pos-v1.0.0-preview.apk \
  --title "v1.0.0 — Coffee Shop QR POS & Loyalty" \
  --notes-file <(sed -n '/^## \[1\.0\.0\]/,/^## \[2\.1\.0\]/p' CHANGELOG.md | sed '$d')
```

### Cách B: Tạo trực tiếp trên giao diện Web GitHub
1. Truy cập repository GitHub → chọn tab **Releases** → bấm **Draft a new release**.
2. Tại mục **Choose a tag**, gõ `v1.0.0` và chọn **Create new tag: v1.0.0 on publish** (Target: nhánh `main`).
3. **Release title:** `v1.0.0 — Coffee Shop QR POS & Loyalty`.
4. **Describe this release:** Sao chép toàn bộ nội dung trong mục `## [1.0.0]` của file [CHANGELOG.md](../CHANGELOG.md).
5. Kéo thả file `.apk` vừa tải từ EAS vào ô **Attach binaries by dropping them here or selecting them**.
6. Bấm **Publish release**.

---

## 6. Ghi nhận Thông tin Build & Release của Nhóm

- **TODO(nhóm):** Điền link build EAS / ngày build `.apk` thực tế.
- **TODO(nhóm):** Điền đường dẫn GitHub Release `v1.0.0` sau khi phát hành xong.
