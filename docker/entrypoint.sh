# #!/bin/sh
# set -e
# cd /var/www/html

# if [ -z "$APP_KEY" ]; then
#   echo "ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show"
#   exit 1
# fi

# # Railway (and similar hosts) inject $PORT (IPv4 + IPv6 listen lines)
# sed -i \
#   -e "s/listen [0-9]* default_server/listen ${PORT:-80} default_server/" \
#   -e "s/listen \[::\]:[0-9]* default_server/listen [::]:${PORT:-80} default_server/" \
#   /etc/nginx/http.d/default.conf

# mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
#          storage/logs storage/app/public storage/app/private bootstrap/cache

# php artisan storage:link --force >/dev/null 2>&1 || true

# if [ "$RUN_MIGRATIONS" = "true" ]; then
#   php artisan migrate --force
# fi

# php artisan config:cache
# php artisan route:cache
# php artisan view:cache
# php artisan event:cache

# # Fix ownership LAST: artisan above runs as root and may create root-owned files
# chown -R www-data:www-data storage bootstrap/cache

# exec "$@"
#!/bin/sh

set -e

cd /var/www/html

echo "=================================="
echo "Starting Laravel POS"
echo "=================================="

# Clear stale configuration cache
php artisan config:clear

# Run migrations
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."

    php artisan migrate --force

    echo "Migrations completed successfully."
else
    echo "Database migrations disabled."
fi

echo "Starting Supervisor..."

exec "$@"
