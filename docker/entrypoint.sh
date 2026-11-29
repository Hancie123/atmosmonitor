#!/bin/sh
# Container entrypoint: warms Laravel caches from runtime environment, optionally migrates, then execs CMD.
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

# Caches must be built at start-up (not build time) so they reflect injected environment variables.
php artisan optimize --quiet

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    php artisan migrate --force
fi

exec "$@"
