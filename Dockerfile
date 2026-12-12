# syntax=docker/dockerfile:1.7

# Composer binary only; PHP comes from the FrankenPHP image.
FROM composer:2.8 AS composer

# FrankenPHP is Caddy + PHP 8.5 in one image.
FROM dunglas/frankenphp:1-php8.5-alpine AS runtime

# intl is required by Symfony; pcntl lets the collector loop handle SIGTERM.
RUN set -eux; \
    apk add --no-cache \
        icu-libs \
        tini \
        su-exec; \
    apk add --no-cache --virtual .build-deps \
        icu-dev \
        $PHPIZE_DEPS; \
    docker-php-ext-install -j"$(nproc)" intl pcntl; \
    apk del .build-deps; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    echo "memory_limit = 256M" > "$PHP_INI_DIR/conf.d/zz-memory.ini"

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/opcache.ini $PHP_INI_DIR/conf.d/opcache.ini
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

WORKDIR /var/www/html

# Install dependencies first so this layer is cached until the lock file changes.
COPY composer.json composer.lock* symfony.lock* ./
RUN set -eux; \
    composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts --no-autoloader || \
    composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN set -eux; \
    composer dump-autoload --no-dev --classmap-authoritative --no-interaction; \
    mkdir -p var/cache var/log var/data; \
    chown -R www-data:www-data var; \
    chmod +x /usr/local/bin/app-entrypoint

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    SERVER_NAME=:80 \
    CADDY_GLOBAL_OPTIONS="" \
    CADDY_TRUSTED_PROXIES="private_ranges"

EXPOSE 80
VOLUME ["/var/www/html/var/data"]

# Runs as root only to fix bind-mount permissions, then drops to www-data.
ENTRYPOINT ["/usr/local/bin/app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
