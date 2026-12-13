#!/usr/bin/env sh
set -eu

# Ensure required writable Laravel directories exist (e.g. when storage is mounted as a volume)
mkdir -p \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/storage/app/public \
    /app/bootstrap/cache

# Create public/storage symlink if missing
if [ ! -e /app/public/storage ]; then
    php /app/artisan storage:link --no-interaction || true
fi

# Cache Laravel config, routes, events, and views at startup in production for web containers
if [ "${APP_ENV:-}" = "production" ] && [ "${1:-}" = "frankenphp" ]; then
    php /app/artisan optimize --no-interaction
fi

exec "$@"
