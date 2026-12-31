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

# Database migrations and seeders
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."

    php artisan migrate --force

    if [ "${RUN_SEEDERS:-false}" = "true" ]; then
        echo "Running database seeders..."

        php artisan db:seed --force
    fi

    echo "Database setup completed successfully."
fi

echo "Starting Supervisor..."

exec "$@"
