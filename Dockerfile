# syntax=docker/dockerfile:1

FROM php:8.6-fpm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        libcurl4-openssl-dev \
        libicu-dev \
        libonig-dev \
        libsqlite3-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        dom \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        pdo_sqlite \
        posix \
        sockets \
        zip \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

RUN composer check-platform-reqs --no-dev

COPY . .

RUN composer dump-autoload \
        --no-dev \
        --no-interaction \
        --optimize \
        --classmap-authoritative \
        --no-scripts \
    && php artisan package:discover --ansi

FROM node:22-bookworm-slim AS assets

WORKDIR /var/www/html

COPY package.json package-lock.json ./

RUN npm ci --no-audit --no-fund

COPY . .

RUN cp .env.example .env \
    && npm run build

FROM php-base AS production

COPY --from=vendor /var/www/html /var/www/html
COPY --from=assets /var/www/html/public/build /var/www/html/public/build

COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

RUN mkdir -p \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R u+rwX,g+rwX storage bootstrap/cache

USER www-data

EXPOSE 9000 8080

CMD ["php-fpm"]
