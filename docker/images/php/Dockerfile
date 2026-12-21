# Один образ используется и для php-fpm, и для консоли (php-cli входит в php-fpm образ) — как в rost.
FROM php:8.4-fpm-alpine AS php-base

WORKDIR /opt/project

# Import extension installer
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/bin/

RUN install-php-extensions bcmath intl opcache pdo_mysql zip @composer

############################################################################
# dev: исходный код монтируется томом из ../../backend
FROM php-base AS php-dev
ENV APP_ENV=local

############################################################################
# prod: код и зависимости внутри образа
FROM php-base AS php-prod
ENV APP_ENV=production \
    LOG_CHANNEL=stderr

COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY backend/ ./
RUN rm -f .env \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
