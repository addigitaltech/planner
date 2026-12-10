#!/bin/sh
set -eu

: "${APP_KEY_B64:?Render must provide the generated APP_KEY_B64 secret}"
: "${DB_URL:?Set DB_URL to the Neon PostgreSQL connection string}"

# Render generates a base64-encoded 256-bit value. Laravel expects the prefix.
export APP_KEY="base64:${APP_KEY_B64}"

# Use Render's public HTTPS URL when APP_URL/ASSET_URL are not explicitly set.
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL}}"
    export ASSET_URL="${ASSET_URL:-${RENDER_EXTERNAL_URL}}"
fi

PORT="${PORT:-10000}"
sed -i -E "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear
php artisan migrate --force
php artisan config:cache

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
