# Stage 1: Shared PHP 8.4 FPM base with all required extensions
FROM php:8.4-fpm-alpine AS php-base
WORKDIR /var/www/html

RUN apk add --no-cache tzdata

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql pdo_sqlite mbstring bcmath gd intl zip opcache

# Stage 2: Install PHP production dependencies using the exact runtime PHP version
FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Stage 3: Build Vite + Tailwind v4 frontend assets (includes vendor for pagination blade scan)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# Stage 4: Final PHP-FPM application image
FROM php-base AS app
COPY docker/php.ini /usr/local/etc/php/conf.d/99-custom.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN rm -f public/hot public/fonts-manifest.dev.json \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

# Stage 5: Nginx web server with baked-in public + compiled Vite assets
FROM nginx:1.27-alpine AS web
WORKDIR /var/www/html
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public ./public
