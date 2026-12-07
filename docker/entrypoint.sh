#!/bin/sh
set -eu

mkdir -p \
    /var/www/html/storage/app/public/products \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

echo "[INFO] Đang chờ MySQL (${DB_HOST:-db}:${DB_PORT:-3306}/${DB_DATABASE:-ltapp}) sẵn sàng..."
ATTEMPTS=0
MAX_ATTEMPTS=40
until php -r '
    $host = getenv("DB_HOST") ?: "db";
    $port = getenv("DB_PORT") ?: "3306";
    $db   = getenv("DB_DATABASE") ?: "ltapp";
    $user = getenv("DB_USERNAME") ?: "coffee";
    $pass = getenv("DB_PASSWORD") ?: "coffee_secret";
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
        echo "[ERROR] Không thể kết nối MySQL sau ${MAX_ATTEMPTS} lần thử." >&2
        exit 1
    fi
    sleep 2
done
echo "[INFO] Đã kết nối MySQL thành công."

if [ ! -L /var/www/html/public/storage ]; then
    rm -rf /var/www/html/public/storage
    php artisan storage:link || true
fi

if [ -d /var/www/html/database/seed-images/products ]; then
    for img in /var/www/html/database/seed-images/products/*.jpg; do
        [ -f "$img" ] || continue
        target="/var/www/html/storage/app/public/products/$(basename "$img")"
        if [ ! -s "$target" ]; then
            cp "$img" "$target"
        fi
    done
fi

php artisan migrate --force

USER_COUNT=$(php -r '
    require "/var/www/html/vendor/autoload.php";
    $app = require "/var/www/html/bootstrap/app.php";
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo \Illuminate\Support\Facades\DB::table("users")->count();
')

if [ "$USER_COUNT" = "0" ]; then
    echo "[INFO] Bảng users đang trống -> chạy php artisan db:seed --force..."
    php artisan db:seed --force
else
    echo "[INFO] Dữ liệu đã được khởi tạo (${USER_COUNT} tài khoản) -> bỏ qua seed trùng lặp."
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "[INFO] Khởi chạy tiến trình nền Laravel Scheduler (schedule:work)..."
su -s /bin/sh www-data -c "php /var/www/html/artisan schedule:work >> /var/www/html/storage/logs/scheduler.log 2>&1" &

echo "[INFO] Khởi chạy máy chủ Coffee Shop QR POS trên cổng 80 (ánh xạ 8000)..."
exec "$@"

