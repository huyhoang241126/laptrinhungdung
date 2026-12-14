# Ma trận Phân quyền (Permissions Matrix)

Tài liệu đối chiếu trực tiếp từ `backend-admin/routes/web.php`, `backend-admin/routes/api.php` và các middleware trong `backend-admin/app/Http/Middleware/`.

## 1. Middleware sử dụng

| Alias | Class | Ý nghĩa |
| :--- | :--- | :--- |
| *(public)* | — | Không yêu cầu đăng nhập. |
| `auth:sanctum` + `customer.active` | `EnsureCustomerIsActive` | Bắt buộc token thuộc `App\Models\Customer`, không bị khóa (`locked`) hoặc xóa mềm (`SoftDeletes`). Nếu vi phạm sẽ thu hồi token và trả `403`. |
| `auth:sanctum` + `active` | `EnsureAccountActive` | Bắt buộc token thuộc `App\Models\User` (`staff` hoặc `admin`) và đang `active` (chặn `Customer` với `403`). |
| `auth` + `active` + `web.staff` | `EnsureWebStaffOrAdmin` | Phiên đăng nhập Web Session của `User` (`admin` hoặc `staff`) chưa bị khóa. |
| `admin.only` (alias `admin`) | `EnsureIsAdmin` | Chỉ cho phép `User` có `role === 'admin'`; `staff` nhận HTTP `403`. |

---

## 2. Ma trận phân quyền Web Portal (`/menu`, `/project/*`)

| Nhóm chức năng / Route | Guest | Customer | Staff (`staff`) | Admin (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| `GET /menu` (Menu công khai tại quầy) | ✅ | ✅ | ✅ | ✅ |
| `GET/POST /project/login` | ✅ | ✅ *(không dùng)* | ✅ | ✅ |
| `POST /project/logout` | ❌ *(302 Login)* | ❌ | ✅ | ✅ |
| `GET /project/pos*`, `POST /project/pos/orders` | ❌ *(302 Login)* | ❌ *(403)* | ✅ | ✅ |
| `GET /project/barista*`, `confirm-payment`, `status`, `cancel`, `refund` | ❌ *(302 Login)* | ❌ *(403)* | ✅ | ✅ |
| `GET /project/orders/{id}/print`, `/labels`, `POST /project/orders/{id}/refund` | ❌ *(302 Login)* | ❌ *(403)* | ✅ | ✅ |
| `GET /project/tables`, `/{id}/current-orders`, `/qr-print*`, `regenerate-qr`, `release`, `/reservations*` | ❌ *(302 Login)* | ❌ *(403)* | ✅ | ✅ |
| `GET /project`, `/project/dashboard` | ❌ *(302 Login)* | ❌ *(403)* | ❌ *(403)* | ✅ |
| `POST/PUT/DELETE /project/tables/*` (Thêm/Sửa/Xóa bàn) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/users/*` (Quản trị Nhân viên & Khóa tài khoản) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/categories/*` (Quản trị Danh mục & Thùng rác) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/products/*`, `/option-groups/*`, `/options/*`, `/suggestions/*` | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/vouchers/*` (Quản trị Voucher & Thùng rác) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/bank-settings` (Cấu hình VietQR & Demo auto-approve) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `/project/customers/*` (Khách hàng, Điểm, Cài đặt hạng & Thùng rác) | ❌ | ❌ | ❌ *(403)* | ✅ |
| `GET /project/orders`, `GET /project/orders/{id}` (Tra cứu lịch sử đơn) | ❌ | ❌ | ❌ *(403)* | ✅ |

---

## 3. Ma trận phân quyền REST API (`/api/*`)

| Nhóm Endpoint | Guest | Customer | Staff (`staff`) | Admin (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| `GET /api/ping` | ✅ | ✅ | ✅ | ✅ |
| `POST /api/customer/register`, `POST /api/customer/login` | ✅ | ✅ | ✅ *(token riêng)* | ✅ *(token riêng)* |
| `POST /api/customer/logout`, `GET/PUT /api/customer/profile` *(chặn sửa `points`/`status`)* | ❌ *(401)* | ✅ | ❌ *(403)* | ❌ *(403)* |
| `GET /api/customer/tables/verify-qr`, `/categories`, `/products*` | ❌ *(401)* | ✅ | ❌ *(403)* | ❌ *(403)* |
| `GET /api/customer/vouchers`, `POST .../redeem`, `GET /my-vouchers`, `/point-transactions` | ❌ *(401)* | ✅ | ❌ *(403)* | ❌ *(403)* |
| `GET/POST /api/customer/orders*`, `confirm-transfer`, `cancel` *(chỉ đơn của chính mình)* | ❌ *(401)* | ✅ | ❌ *(403)* | ❌ *(403)* |
| `POST /api/auth/login` | ✅ | ✅ *(tài khoản `users`)* | ✅ | ✅ |
| `POST /api/auth/logout`, `/api/me*`, `/api/categories`, `/api/products`, `/api/tables` | ❌ *(401)* | ❌ *(403)* | ✅ | ✅ |
| `/api/orders*`, `/api/reservations*`, `/api/history/today` | ❌ *(401)* | ❌ *(403)* | ✅ | ✅ |
| `GET/POST/PUT /api/customers*` *(Staff chỉ xem/tạo/sửa tên & SĐT; **chỉ Admin được sửa `points`**)* | ❌ *(401)* | ❌ *(403)* | ✅ *(403 nếu gửi `points`)* | ✅ |
| `GET /api/suggestions/*` | ❌ *(401)* | ❌ *(403)* | ❌ *(403)* | ✅ |
