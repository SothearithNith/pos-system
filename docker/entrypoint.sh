#!/bin/sh

set -e

cd /var/www/html

echo "=================================="
echo "Starting Laravel POS"
echo "=================================="

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY is not set."
    exit 1
fi

mkdir -p storage/framework/cache \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         storage/app/public \
         storage/app/private \
         bootstrap/cache

php artisan storage:link --force >/dev/null 2>&1 || true

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
    echo "Migrations completed successfully."
fi

echo "Starting Supervisor..."

exec "$@"
