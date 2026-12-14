# Sơ đồ Use Case theo Vai trò — Coffee Shop QR POS & Loyalty

## 1. Sơ đồ Use Case tổng quan

```mermaid
flowchart LR
    Khach(["Khách hàng (Mobile App / Tại quầy)"])
    Staff(["Pha chế / Thu ngân (staff)"])
    Admin(["Quản trị viên (admin)"])

    subgraph Mobile_Public["Phân hệ Khách hàng & Công khai"]
        UC1["Cấu hình IP Server & Ping"]
        UC2["Đăng ký / Đăng nhập / Cập nhật hồ sơ"]
        UC3["Quét QR Bàn hoặc Chọn Mang đi"]
        UC4["Xem Thực đơn, Chọn Size/Đường/Đá/Topping"]
        UC5["Đặt món & Thanh toán VietQR / Tiền mặt / 0đ"]
        UC6["Báo đã chuyển khoản & Theo dõi 4 bước"]
        UC7["Hủy đơn chưa thanh toán"]
        UC8["Đổi điểm lấy Voucher & Xem sổ điểm"]
        UC9["Xem & In Menu công khai (/menu)"]
    end

    subgraph Counter_Ops["Phân hệ Vận hành Quầy & Pha chế"]
        UC10["Bán tại quầy POS (/project/pos)"]
        UC11["Xác nhận đã nhận tiền VietQR / Tiền mặt"]
        UC12["Cập nhật pha chế Kanban (Chờ -> Đang pha -> Hoàn tất)"]
        UC13["In Bill 80mm & Tem dán ly 50x30mm"]
        UC14["Hoàn tiền đơn đã thanh toán & Hủy đơn"]
        UC15["Xem QR Bàn, Làm mới QR, Xem món & thời gian chờ, Trả bàn"]
        UC16["Quản lý lịch Đặt bàn trước"]
    end

    subgraph Admin_Mgmt["Phân hệ Quản trị Hệ thống"]
        UC17["Xem Dashboard doanh thu 7 ngày"]
        UC18["Quản lý Danh mục & Thực đơn + Gợi ý tạo món"]
        UC19["Quản lý Nhóm tùy chọn & Topping"]
        UC20["Quản lý Voucher & Hạng thành viên Loyalty"]
        UC21["Quản lý Khách hàng & Điều chỉnh điểm thủ công"]
        UC22["Quản lý Nhân sự (Tạo/Sửa/Khóa tài khoản)"]
        UC23["Cấu hình Ngân hàng VietQR & Chế độ Demo"]
        UC24["Quản lý Thùng rác & Khôi phục dữ liệu xóa mềm"]
        UC25["Tra cứu Lịch sử đơn hàng chi tiết"]
    end

    Khach --> UC1
    Khach --> UC2
    Khach --> UC3
    Khach --> UC4
    Khach --> UC5
    Khach --> UC6
    Khach --> UC7
    Khach --> UC8
    Khach --> UC9

    Staff --> UC9
    Staff --> UC10
    Staff --> UC11
    Staff --> UC12
    Staff --> UC13
    Staff --> UC14
    Staff --> UC15
    Staff --> UC16

    Admin --> Staff
    Admin --> UC17
    Admin --> UC18
    Admin --> UC19
    Admin --> UC20
    Admin --> UC21
    Admin --> UC22
    Admin --> UC23
    Admin --> UC24
    Admin --> UC25
```

## 2. Đặc tả tóm tắt theo tác nhân

| Tác nhân | Phạm vi truy cập | Nghiệp vụ chính |
| :--- | :--- | :--- |
| **Khách hàng** | Mobile App (`/api/customer/*`), trang công khai `/menu` | Quét QR bàn (`COFFEE_QR\|...`) hoặc chọn Mang đi; chọn món kèm tùy chọn; áp voucher; thanh toán VietQR / tiền mặt / đổi thưởng 0đ; theo dõi tiến trình pha chế; đổi điểm lấy voucher và xem lịch sử điểm. |
| **Pha chế / Thu ngân (`staff`)** | `/project/pos`, `/project/barista`, `/project/tables`, `/project/orders/{id}/print\|labels\|refund`, API `/api/*` | Lập đơn tại quầy POS (tìm khách theo SĐT, tính tiền thừa, sinh VietQR); xác nhận tiền về; vận hành Kanban 4 cột; in bill nhiệt 80mm & tem 50x30mm; theo dõi món & thời gian chờ của từng bàn; trả bàn; tạo/xử lý đặt bàn. |
| **Quản trị viên (`admin`)** | Toàn bộ quyền của `staff` + khu vực `admin.only` trên `/project/*` & `/api/suggestions/*` | Xem Dashboard tổng quan; quản trị thực đơn, nhóm tùy chọn, gợi ý tạo món thông minh; quản trị danh mục, voucher, khách hàng (chỉnh điểm thủ công), nhân viên (khóa/mở khóa); cấu hình ngân hàng VietQR; khôi phục/xóa vĩnh viễn từ thùng rác. |
