#!/bin/sh
set -eu

# Runs as root to make the bind mount writable, then switches to www-data.
APP_USER="${APP_USER:-www-data}"
APP_GROUP="${APP_GROUP:-www-data}"
DATA_DIR="${DATA_DIR:-/var/www/html/var/data}"

mkdir -p "$DATA_DIR"
if [ -n "${HOST_UID:-}" ] && [ -n "${HOST_GID:-}" ]; then
    # Match the host uid/gid so the bind mount stays writable on both sides.
    if ! getent group "$HOST_GID" >/dev/null; then
        addgroup -g "$HOST_GID" -S hostgroup 2>/dev/null || true
        APP_GROUP="hostgroup"
    fi
    if ! getent passwd "$HOST_UID" >/dev/null; then
        adduser -u "$HOST_UID" -G "$APP_GROUP" -S -D -H hostuser 2>/dev/null || true
        APP_USER="hostuser"
    fi
fi

chown -R "$APP_USER:$APP_GROUP" "$DATA_DIR" /var/www/html/var || true

# Caddy needs writable storage for its locks.
mkdir -p /data/caddy/locks /config/caddy
chown -R "$APP_USER:$APP_GROUP" /data/caddy /config/caddy || true

MIGRATE_PHP="${MIGRATION_PHP:-php -d memory_limit=512M}"

if [ "${RUN_MIGRATIONS:-1}" = "1" ]; then
    echo "[entrypoint] Running database migrations..."
    # shellcheck disable=SC2086
    su-exec "$APP_USER:$APP_GROUP" $MIGRATE_PHP /var/www/html/bin/console \
        doctrine:migrations:migrate --no-interaction --allow-no-migration || {
        echo "[entrypoint] First migration attempt failed, retrying in 5s..." >&2
        sleep 5
        su-exec "$APP_USER:$APP_GROUP" $MIGRATE_PHP /var/www/html/bin/console \
            doctrine:migrations:migrate --no-interaction --allow-no-migration
    }
fi

if [ "${APP_ENV:-prod}" = "prod" ] && [ "${SKIP_CACHE_WARMUP:-0}" != "1" ]; then
    su-exec "$APP_USER:$APP_GROUP" php /var/www/html/bin/console cache:warmup --env=prod --no-debug || true
fi

echo "[entrypoint] Starting FrankenPHP as $APP_USER:$APP_GROUP..."
exec tini -- su-exec "$APP_USER:$APP_GROUP" "$@"
