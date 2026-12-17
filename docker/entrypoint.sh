#!/bin/sh
set -e

cd /var/www/html

mkdir -p \
    storage/app/private/backups \
    storage/app/private/identity-documents \
    storage/app/private/lpg-proofs \
    storage/app/private/imports \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ "${AUTO_MIGRATE:-0}" = "1" ]; then
    echo "[kdmp] menjalankan migrasi database..."
    php artisan migrate --force
fi

if [ "${CACHE_OPTIMIZE:-1}" = "1" ]; then
    php artisan optimize
fi

exec "$@"
