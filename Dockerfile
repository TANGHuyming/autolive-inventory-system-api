# syntax=docker/dockerfile:1

ARG PHP_VERSION=8.5

# -----------------------------------------------------------------------------
# Base image: FrankenPHP + PHP extensions required across dev and prod
# -----------------------------------------------------------------------------
FROM dunglas/frankenphp:1-php${PHP_VERSION} AS base

WORKDIR /app

ENV SERVER_NAME=:8000 \
    CADDY_GLOBAL_OPTIONS="" \
    FRANKENPHP_CONFIG=""

# Enforce patched PHP runtime (>= 8.5.13 for PHP2Shell fixes)
RUN php -r 'exit(version_compare(PHP_VERSION, "8.5.13", ">=") ? 0 : 1);'

# Install PHP extensions for PostgreSQL, Redis, queues, and Laravel core
# Note: OPcache is built into PHP 8.5 core and must not be installed separately
RUN install-php-extensions \
    pdo_pgsql \
    pgsql \
    redis \
    pcntl \
    intl \
    zip \
    bcmath

# Shared PHP limits (InventoryRequest allows multiple 5MB image uploads)
RUN { \
    echo "upload_max_filesize=10M"; \
    echo "post_max_size=25M"; \
    echo "memory_limit=256M"; \
    echo "expose_php=Off"; \
} > /usr/local/etc/php/conf.d/99-app.ini

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]

# -----------------------------------------------------------------------------
# Development target: includes Composer, Xdebug, and dev PHP settings
# -----------------------------------------------------------------------------
FROM base AS dev

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN install-php-extensions xdebug \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# -----------------------------------------------------------------------------
# Composer vendor builder for production (no dev dependencies)
# -----------------------------------------------------------------------------
FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --no-autoloader

COPY app ./app
COPY database ./database

RUN composer dump-autoload --no-dev --optimize --no-scripts

# -----------------------------------------------------------------------------
# Production target: slim runtime, production PHP/OPcache config, non-root user
# -----------------------------------------------------------------------------
FROM base AS prod

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/99-opcache.ini

COPY --chown=www-data:www-data . /app
COPY --from=vendor --chown=www-data:www-data /app/vendor /app/vendor

RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/app/public \
        bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && usermod -s /bin/bash www-data

USER www-data

RUN php artisan package:discover --ansi

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/up') === false ? 1 : 0);"
