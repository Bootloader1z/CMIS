# syntax=docker/dockerfile:1.6
# =====================================================================
# CMIS - PHP-FPM application container
# =====================================================================

# ---- Stage 1: Composer dependencies ---------------------------------
FROM composer:2 AS deps
WORKDIR /build
COPY composer.json composer.lock* ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_HOME=/tmp/composer-cache \
    composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader \
        --classmap-authoritative

# ---- Stage 2: Runtime -----------------------------------------------
FROM php:8.2-fpm-alpine AS runtime

RUN set -eux; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS libzip-dev oniguruma-dev libpng-dev libjpeg-turbo-dev; \
    apk add --no-cache \
        libzip oniguruma libpng libjpeg-turbo tini curl; \
    docker-php-ext-install -j"$(nproc)" \
        pdo_mysql zip mbstring gd opcache pcntl; \
    pecl install redis; \
    docker-php-ext-enable redis; \
    apk del --no-network .build-deps; \
    rm -rf /tmp/* /var/tmp/* /usr/src/*

COPY docker/php.ini      /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www/html

COPY --from=deps --chown=www-data:www-data /build/vendor ./vendor
COPY --chown=www-data:www-data . .

RUN set -eux; \
    rm -rf ./.aidlc ./docker ./Dockerfile ./docker-compose.yml \
           ./.dockerignore 2>/dev/null || true; \
    mkdir -p storage/logs storage/framework/cache/data \
             storage/framework/sessions storage/framework/views \
             storage/app/public bootstrap/cache; \
    chown -R www-data:www-data /var/www/html; \
    find /var/www/html -type d -exec chmod 750 {} \; ; \
    find /var/www/html -type f -exec chmod 640 {} \; ; \
    chmod -R 770 storage bootstrap/cache; \
    chmod 755 artisan

USER www-data

EXPOSE 9000

ENTRYPOINT ["/sbin/tini", "--"]
CMD ["php-fpm", "-F", "-O"]

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=5 \
    CMD php-fpm -t || exit 1
