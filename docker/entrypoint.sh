#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    storage/app/private/imports \
    storage/app/public/public-documents \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

if [ ! -L public/storage ]; then
    php artisan storage:link --force || true
fi

if [ -n "${DB_HOST:-}" ] && [ "${DB_CONNECTION:-pgsql}" = "pgsql" ]; then
    echo "[GURINDAM-KEU] Waiting for PostgreSQL at ${DB_HOST}:${DB_PORT:-5432}..."
    for i in $(seq 1 30); do
        if pg_isready -h "${DB_HOST}" -p "${DB_PORT:-5432}" -U "${DB_USERNAME:-postgres}" >/dev/null 2>&1; then
            echo "[GURINDAM-KEU] PostgreSQL is ready."
            break
        fi
        sleep 2
    done
fi

echo "[GURINDAM-KEU] Running migrations..."
php artisan migrate --force

if [ "${AUTO_SEED_SIMULATION:-false}" = "true" ]; then
    NEEDS_SEED=$(php artisan tinker --execute='
        $users = \App\Models\User::count();
        $ver = \App\Models\SystemSetting::getValue("simulation_seed_version");
        echo ($users === 0 || ($ver["version"] ?? 0) < 2) ? "yes" : "no";
    ' 2>/dev/null | tail -n 1 || echo "no")
    if [ "${NEEDS_SEED}" = "yes" ]; then
        echo "[GURINDAM-KEU] Seeding / upgrading Kota Tanjungpinang simulation dataset..."
        php artisan db:seed --force
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[GURINDAM-KEU] Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
