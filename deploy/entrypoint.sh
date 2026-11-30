#!/bin/sh
set -e
cd /app/api

# Render cung cấp địa chỉ công khai qua RENDER_EXTERNAL_URL
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"
export REALTIME_SECRET="${REALTIME_SECRET:-$(head -c 24 /dev/urandom | base64)}"
if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show --no-ansi)"
fi

# Bản demo: database SQLite được tạo mới và nạp dữ liệu mẫu mỗi lần khởi động
touch database/database.sqlite
chown www-data:www-data database/database.sqlite
php artisan migrate:fresh --seed --force --no-interaction
chown -R www-data:www-data database storage

php artisan config:cache
php artisan route:cache
php artisan view:cache

# php-fpm cần đọc biến môi trường của container
sed -i 's/^;\?clear_env = .*/clear_env = no/' /usr/local/etc/php-fpm.d/www.conf
grep -q '^clear_env' /usr/local/etc/php-fpm.d/www.conf || echo 'clear_env = no' >> /usr/local/etc/php-fpm.d/www.conf

envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

exec supervisord -c /etc/supervisord.conf
