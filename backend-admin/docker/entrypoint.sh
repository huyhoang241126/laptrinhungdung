#!/bin/sh
set -eu

# Kiểm tra nghiêm ngặt các biến môi trường nhạy cảm bắt buộc
if [ -z "${APP_KEY:-}" ]; then
    echo "[ERROR] Biến môi trường APP_KEY đang để trống. Hãy tạo APP_KEY (vd: base64:...) trong file .env trước khi khởi chạy." >&2
    exit 1
fi

if [ -z "${DB_PASSWORD:-}" ]; then
    echo "[ERROR] Biến môi trường DB_PASSWORD đang để trống. Hãy thiết lập mật khẩu cơ sở dữ liệu trong file .env." >&2
    exit 1
fi

if [ -z "${ADMIN_PASSWORD:-}" ]; then
    echo "[ERROR] Biến môi trường ADMIN_PASSWORD đang để trống. Hãy thiết lập mật khẩu tài khoản quản trị trong file .env." >&2
    exit 1
fi

mkdir -p \
    /var/www/html/storage/app/public/products \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# Đợi dịch vụ cơ sở dữ liệu sẵn sàng nhận kết nối PDO
echo "[INFO] Đang đợi cơ sở dữ liệu (${DB_HOST:-db}:${DB_PORT:-3306}/${DB_DATABASE:-ltapp}) sẵn sàng..."
ATTEMPTS=0
MAX_ATTEMPTS=30
until php -r '
    $host = getenv("DB_HOST") ?: "db";
    $port = getenv("DB_PORT") ?: "3306";
    $db   = getenv("DB_DATABASE") ?: "ltapp";
    $user = getenv("DB_USERNAME") ?: "coffee";
    $pass = getenv("DB_PASSWORD") ?: "";
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        exit(0);
    } catch (Throwable $e) {
        exit(1);
    }
'; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge "$MAX_ATTEMPTS" ]; then
        echo "[ERROR] Không thể kết nối tới cơ sở dữ liệu sau ${MAX_ATTEMPTS} lần thử." >&2
        exit 1
    fi
    sleep 2
done
echo "[INFO] Đã kết nối cơ sở dữ liệu thành công."

# Tạo liên kết tượng trưng public/storage -> storage/app/public
if [ ! -L /var/www/html/public/storage ]; then
    rm -rf /var/www/html/public/storage
    php artisan storage:link
fi

# Chạy migration tự động
echo "[INFO] Đang thực thi php artisan migrate --force..."
php artisan migrate --force

# Chỉ seed dữ liệu mẫu khi và chỉ khi bảng users hoàn toàn rỗng
USER_COUNT=$(php -r '
    require "/var/www/html/vendor/autoload.php";
    $app = require "/var/www/html/bootstrap/app.php";
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo \Illuminate\Support\Facades\DB::table("users")->count();
')

if [ "$USER_COUNT" = "0" ]; then
    echo "[INFO] Bảng users đang rỗng (0 bản ghi) -> tiến hành php artisan db:seed --force..."
    php artisan db:seed --force
else
    echo "[INFO] Bảng users đã có ${USER_COUNT} bản ghi -> bỏ qua db:seed để tránh trùng lặp dữ liệu."
fi

# Đảm bảo quyền ghi cho tiến trình Apache (www-data)
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "[INFO] Khởi chạy Apache ở tiến trình chính..."
exec "$@"

