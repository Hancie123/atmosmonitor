# syntax=docker/dockerfile:1.7
#
# AtmosMonitor — production image
#   Stage 1 (vendor):  PHP dependencies, no dev packages
#   Stage 2 (assets):  Vite / React production build
#   Stage 3 (runtime): php-fpm + nginx under supervisord, non-root, port 8080
#
ARG PHP_VERSION=8.3
ARG NODE_VERSION=24

############################
# Stage 1 — Composer deps
############################
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist \
        --ignore-platform-req=ext-*

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

############################
# Stage 2 — Frontend assets
############################
FROM node:${NODE_VERSION}-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
# Tailwind scans Laravel's pagination views via @source.
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
                   ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

############################
# Stage 3 — Runtime
############################
FROM php:${PHP_VERSION}-fpm-alpine AS runtime

LABEL org.opencontainers.image.title="atmosmonitor" \
      org.opencontainers.image.description="AtmosMonitor air quality monitoring (Laravel + Inertia/React)" \
      org.opencontainers.image.licenses="MIT"

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl zip opcache pcntl \
    && apk add --no-cache nginx supervisor curl tini \
    && rm -rf /var/cache/apk/*

# CA bundle for TLS to Amazon RDS (MYSQL_ATTR_SSL_CA). Azure MySQL chains to the system roots.
ADD --chmod=0644 https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem /etc/ssl/certs/rds-global-bundle.pem

COPY docker/php/php.ini        /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf       /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/nginx/nginx.conf   /etc/nginx/nginx.conf
COPY docker/supervisord.conf   /etc/supervisord.conf
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs bootstrap/cache /tmp/nginx \
    && chown -R www-data:www-data storage bootstrap/cache /tmp/nginx /var/lib/nginx /var/log/nginx \
    && rm -f public/hot

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    INERTIA_SSR_ENABLED=false

USER www-data
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/sbin/tini", "--", "entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
