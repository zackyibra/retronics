#!/bin/sh
set -eu

cd /app

# Configure Apache to listen on Railway's injected $PORT (default 8080)
APP_PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure required storage directories exist (especially when mounting an empty Railway Volume on /app/storage)
mkdir -p \
    /app/storage/app/public \
    /app/storage/app/private/verifications/ktp \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs

# Populate default product images into storage/app/public if missing (without overwriting user uploads)
if [ -d /app/public/images/products ]; then
    cp -n /app/public/images/products/* /app/storage/app/public/ 2>/dev/null || true
fi

# Fallback APP_KEY persisted in /app/storage/.app_key if not configured in Railway Variables
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -f /app/storage/.app_key ]; then
        php -r "echo 'base64:' . base64_encode(random_bytes(32));" > /app/storage/.app_key
    fi
    APP_KEY="$(cat /app/storage/.app_key)"
    export APP_KEY
fi

# Ensure SQLite database file exists when using sqlite driver
DB_CONN="${DB_CONNECTION:-sqlite}"
if [ "$DB_CONN" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/app/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    touch "$DB_PATH"
fi

# Recreate public/storage symlink cleanly
rm -rf /app/public/storage
php artisan storage:link --no-interaction

# Run migrations
php artisan migrate --force --no-interaction

# Seed demo catalog & accounts once when database is empty or demo user is missing (if ALLOW_DEMO_SEED=true)
if [ "${ALLOW_DEMO_SEED:-false}" = "true" ]; then
    USER_COUNT="$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();" 2>/dev/null || echo "0")"
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force --no-interaction
    else
        DEMO_READY="$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo (App\Models\User::where('email', 'yusuf12@gmail.com')->exists() && App\Models\Rental::where('rental_code', 'RET-YSF-011')->exists()) ? '1' : '0';" 2>/dev/null || echo "0")"
        if [ "$DEMO_READY" = "0" ]; then
            php artisan db:seed --class=DemoPresentationSeeder --force --no-interaction
        fi
    fi
fi

# Cache config and Blade views (skip route:cache because routes/web.php contains Closure routes)
php artisan config:clear --no-interaction
php artisan config:cache --no-interaction
php artisan view:cache --no-interaction

# Ensure Apache user owns writable directories
chown -R www-data:www-data /app/storage /app/bootstrap/cache
if [ "$DB_CONN" = "sqlite" ]; then
    chown -R www-data:www-data "$(dirname "${DB_DATABASE:-/app/database/database.sqlite}")"
fi

# Ensure only mpm_prefork is loaded for mod_php
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

exec apache2-foreground
