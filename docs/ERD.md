# Sơ đồ Thực thể Kết hợp (ERD) — Coffee Shop QR POS & Loyalty

Tài liệu được tổng hợp trực tiếp từ 25 file migration trong `backend-admin/database/migrations/` (tổng 24 bảng).

## 1. Sơ đồ ERD tổng thể

```mermaid
erDiagram
    users ||--o{ orders : "creates (user_id)"
    users ||--o{ orders : "prepares (barista_id)"
    users ||--o{ payments : "collects (user_id)"
    users ||--o{ refunds : "approves (refunded_by)"
    users ||--o{ point_transactions : "adjusts (created_by)"

    categories ||--o{ products : "contains"
    products ||--o{ product_option_groups : "configures"
    product_option_groups ||--o{ product_options : "contains"
    products ||--o{ order_items : "ordered_in"
    products ||--o{ vouchers : "free_product_id"

    dining_tables ||--o{ orders : "serves"
    dining_tables ||--o{ reservations : "booked_for"

    customers ||--o{ orders : "places"
    customers ||--o{ customer_vouchers : "owns"
    customers ||--o{ point_transactions : "has_ledger"

    vouchers ||--o{ customer_vouchers : "redeemed_as"
    vouchers ||--o{ point_transactions : "voucher_id"

    customer_vouchers ||--o| orders : "applied_to"

    orders ||--o{ order_items : "contains"
    orders ||--o| payments : "paid_by"
    orders ||--o| refunds : "refunded_by"
    orders ||--o{ point_transactions : "order_id"

    order_items ||--o{ order_item_options : "snapshots"
    product_options ||--o{ order_item_options : "references"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin,staff"
        enum status "active,locked"
    }

    categories {
        bigint id PK
        string name
        text description
        timestamp deleted_at
        tinyint active_key
    }

    products {
        bigint id PK
        bigint category_id FK
        string name
        text description
        int price
        enum status "available,out_of_stock"
        string image_path
        timestamp deleted_at
        tinyint active_key
    }

    product_option_groups {
        bigint id PK
        bigint product_id FK
        string name
        enum type "single,multiple"
        boolean is_required
        smallint min_select
        smallint max_select
        smallint sort_order
        boolean is_active
    }

    product_options {
        bigint id PK
        bigint group_id FK
        string name
        int extra_price
        boolean is_default
        boolean is_active
        smallint sort_order
    }

    dining_tables {
        bigint id PK
        int table_number UK
        int capacity
        enum status "empty,occupied"
        datetime occupied_at
        string qr_token UK
    }

    customers {
        bigint id PK
        string name
        string phone
        date birthday
        smallint birthday_voucher_year
        string password
        int points
        int lifetime_points
        enum status "active,locked"
        timestamp deleted_at
        tinyint active_key
    }

    vouchers {
        bigint id PK
        string code
        string name
        text description
        enum type "fixed,percent,free_item"
        int discount_value
        int max_discount
        bigint free_product_id FK
        int points_required
        int min_order_amount
        timestamp starts_at
        timestamp expires_at
        smallint valid_days
        int usage_limit_total
        int per_customer_limit
        boolean is_active
        timestamp deleted_at
        tinyint active_key
    }

    customer_vouchers {
        bigint id PK
        bigint customer_id FK
        bigint voucher_id FK
        enum status "unused,used,expired"
        datetime redeemed_at
        timestamp expires_at
        datetime used_at
        bigint order_id FK
    }

    orders {
        bigint id PK
        string order_code UK
        enum order_type "dine_in,takeaway"
        int queue_number
        bigint user_id FK
        bigint barista_id FK
        bigint table_id FK
        bigint customer_id FK
        bigint customer_voucher_id FK
        datetime order_date
        timestamp expires_at
        timestamp estimated_ready_at
        enum status "pending,completed,cancelled"
        enum payment_status "unpaid,pending_verification,paid,refunded"
        string payment_method
        enum preparation_status "waiting,preparing,served,cancelled"
        int total_amount
        int discount_amount
        int final_amount
        int points_redeemed
        int points_earned
        string cancel_reason
        string transfer_content
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        int quantity
        int price
        int amount
        string note
    }

    order_item_options {
        bigint id PK
        bigint order_item_id FK
        bigint option_id FK
        string group_name
        string option_name
        int extra_price
    }

    payments {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        enum payment_method "cash,transfer,card,vietqr,voucher"
        int amount
        int amount_received
        int change_amount
        datetime payment_time
    }

    refunds {
        bigint id PK
        bigint order_id FK
        int amount
        int points_clawed_back
        int points_shortfall
        string reason
        bigint refunded_by FK
        timestamp created_at
    }

    point_transactions {
        bigint id PK
        bigint customer_id FK
        enum type "earn,redeem,refund,admin_adjust,expire"
        int points
        int balance_after
        bigint order_id FK
        bigint voucher_id FK
        bigint created_by FK
        string note
        timestamp created_at
    }

    reservations {
        bigint id PK
        string customer_name
        string customer_phone
        int guest_count
        bigint table_id FK
        datetime reservation_time
        enum status "confirmed,cancelled,completed"
    }
```

## 2. Các bảng cấu hình, gợi ý & xác thực độc lập

| Nhóm bảng | Tên bảng | Mục đích |
| :--- | :--- | :--- |
| **Cấu hình hệ thống** | `bank_settings` | Tài khoản ngân hàng VietQR (`bank_id`, `account_no`, `account_name`, `qr_template`, `auto_approve_demo`). |
| | `settings` | Cặp `key`/`value` cấu hình vận hành (`avg_prep_minutes_per_order`, `unpaid_order_expire_minutes`, `cash_order_expire_minutes`, ngưỡng & hệ số hạng thành viên, voucher sinh nhật, thông tin quán cho `/menu`). |
| **Gợi ý tạo món thông minh** | `suggestion_dishes` | Kho gợi ý tên món, mô tả, giá tham chiếu, bộ size/topping mặc định. |
| | `suggestion_sizes` | Bảng gợi ý size theo từng nhóm danh mục (`category_group`). |
| | `suggestion_toppings` | Danh sách topping phổ biến kèm từ khóa món và giá đề xuất. |
| **Xác thực Sanctum** | `personal_access_tokens` | Lưu Bearer token (đa hình `tokenable_type`: `Customer` hoặc `User`), `last_used_at`, `expires_at`. |

## 3. Quy ước thiết kế dữ liệu cốt lõi

1. **Xóa mềm & chỉ mục điều kiện `active_key`:** 4 bảng `categories`, `products`, `customers`, `vouchers` dùng `SoftDeletes` kết hợp cột sinh ảo `active_key = IF(deleted_at IS NULL, 1, NULL)` và chỉ mục `UNIQUE(col, active_key)` để cho phép tạo lại tên/mã/SĐT sau khi xóa mềm mà không làm gãy khóa ngoại của hóa đơn hay lịch sử điểm cũ.
2. **Bảo toàn Snapshot hóa đơn:** `order_items.price` và `order_item_options` (`group_name`, `option_name`, `extra_price`) lưu giá tại thời điểm tạo đơn; khi Admin sửa giá món hoặc tùy chọn sau đó, hóa đơn/bill 80mm/tem cũ không bị thay đổi.
3. **Sổ cái điểm `point_transactions`:** Mọi thay đổi `customers.points` / `lifetime_points` phải đi qua `LoyaltyService::applyPointDelta()` bên trong `DB::transaction` + `lockForUpdate()`.
4. **Phiên ngồi tại bàn (`occupied_at`):** `dining_tables.occupied_at` đánh dấu mốc bắt đầu phiên phục vụ hiện tại để hiển thị món đang gọi & thời gian chờ trên `/project/tables` và tránh giải phóng bàn nhầm khi hủy đơn phụ.
