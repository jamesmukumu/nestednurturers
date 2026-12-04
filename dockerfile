FROM node:22-bookworm-slim AS frontend

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
ARG NODE_BUILD_HEAP_MB=640
RUN NODE_OPTIONS="--max-old-space-size=${NODE_BUILD_HEAP_MB}" npm run build

FROM php:8.4-fpm-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libxml2-dev \
        libzip-dev \
        procps \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        zip \
    && rm -rf /var/lib/apt/lists/*

FROM php-base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

FROM php-base AS app

WORKDIR /var/www/html

COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=frontend /var/www/html/public/build ./public/build
COPY --from=frontend /var/www/html/bootstrap/ssr ./bootstrap/ssr
COPY . .
COPY --chmod=755 docker/app-entrypoint.sh /var/www/html/docker/app-entrypoint.sh

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && php artisan package:discover --ansi \
    && chmod 755 /var/www/html \
    && find app bootstrap config database public resources routes vendor -type d -exec chmod 755 {} + \
    && find app bootstrap config database public resources routes -type f -exec chmod 644 {} + \
    && find vendor -type f -exec chmod a+r {} + \
    && chmod 644 artisan \
    && chown -R www-data:www-data storage bootstrap/cache

RUN su -s /bin/sh www-data -c \
    'unreadable=$(find app bootstrap config database public resources routes vendor -type f ! -readable -print -quit) && test -z "$unreadable" && blocked=$(find app bootstrap config database public resources routes vendor -type d ! -executable -print -quit) && test -z "$blocked" && php artisan --version'

ENTRYPOINT ["/var/www/html/docker/app-entrypoint.sh"]
CMD ["php-fpm"]

FROM node:22-bookworm-slim AS ssr

WORKDIR /var/www/html
ENV NODE_ENV=production

COPY package.json package-lock.json ./
COPY --from=frontend /var/www/html/node_modules ./node_modules
COPY --from=frontend /var/www/html/bootstrap/ssr ./bootstrap/ssr

EXPOSE 13714
CMD ["node", "bootstrap/ssr/ssr.js"]

FROM nginx:1.28-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
COPY --chmod=755 docker/nginx/20-storage-link.sh /docker-entrypoint.d/20-storage-link.sh
RUN ln -sfn ../storage/app/public /var/www/html/public/storage
