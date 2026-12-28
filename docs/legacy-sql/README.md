# Ghi chú về các file SQL cũ (`ltapp*.sql`)

Hệ thống hiện sử dụng **duy nhất một nguồn chuẩn** để khởi tạo và nâng cấp cơ sở dữ liệu:

- **Schema:** 21 file migration tại `backend-admin/database/migrations/`
- **Dữ liệu mẫu & ảnh:** `backend-admin/database/seeders/` (`DatabaseSeeder`, `ProductOptionSeeder`, `SettingSeeder`, `MenuSuggestionSeeder`) và `backend-admin/database/seed-images/products/`

## Lý do loại bỏ các file `ltapp.sql`, `ltapp_v2.sql`, `ltapp_v3.sql`

1. Các file dump `.sql` cũ trước đây dễ bị lệch schema so với các migration bổ sung về sau (ví dụ bảng tùy chọn món, `refunds`, `point_transactions`, `active_key` cho `SoftDeletes`, cột `occupied_at` của bàn).
2. `docker-compose.yml` cùng `docker/entrypoint.sh` hiện khởi tạo trực tiếp từ **MySQL 8 trống**: tự động chạy `php artisan migrate --force` và `php artisan db:seed --force` (chỉ seed khi bảng `users` trống), đồng thời tự chép 26 ảnh sản phẩm mẫu (cho 50 món) nếu thiếu.
3. Để tránh nhầm lẫn và trùng lặp nguồn chân lý, các file `ltapp*.sql` đã được dọn khỏi thư mục làm việc ở commit `1db552b`. Nếu cần xem lại bản dump lịch sử vì mục đích tham khảo, có thể trích xuất từ Git history:

```bash
git show e3a4dd6:ltapp_v3.sql > /tmp/ltapp_v3_legacy.sql
```
