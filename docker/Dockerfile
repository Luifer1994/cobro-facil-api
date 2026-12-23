# syntax=docker/dockerfile:1
# Imágenes de producción del API (las construye .github/workflows/publish.yml y las publica en GHCR).
#   production — php-fpm con el código y vendor adentro (api, worker, scheduler, reverb)
#   nginx      — sirve public/ y le pasa PHP a `api` y el tiempo real (/app) a `reverb`

ARG PHP_VERSION=8.4

FROM php:${PHP_VERSION}-fpm-alpine AS base

RUN apk add --no-cache icu-libs libzip libpq freetype libjpeg-turbo libpng libwebp \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS icu-dev libzip-dev postgresql-dev freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev linux-headers \
    && docker-php-ext-configure intl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip bcmath opcache gd pcntl sockets \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# Solo para cachear `composer install`.
FROM base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

FROM base AS production
COPY docker/php/php.prod.ini /usr/local/etc/php/conf.d/99-cobrofacil.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-cobrofacil.conf
ENV APP_ENV=production
COPY --from=vendor /var/www/html /var/www/html
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/temp bootstrap/cache \
    && chown -R www-data:www-data /var/www/html
USER www-data
CMD ["php-fpm"]

FROM nginx:1.27-alpine AS nginx
COPY --from=production /var/www/html/public /var/www/html/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
