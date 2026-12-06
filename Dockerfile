# syntax=docker/dockerfile:1

# ---------- 1) Composer deps ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# ignore only missing extensions, still enforce the PHP version
RUN composer install --no-dev --no-interaction --no-progress --no-scripts \
    --prefer-dist --optimize-autoloader --ignore-platform-req='ext-*'
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts --ignore-platform-req='ext-*'

# ---------- 2) Frontend assets (Vite + Tailwind) ----------
# glibc image (not alpine): Tailwind/Rollup/Lightning CSS native binaries install reliably
FROM node:22-slim AS assets
WORKDIR /app
# Vite bakes VITE_* vars at build time. Uncomment if you use any:
# ARG VITE_APP_NAME
# ENV VITE_APP_NAME=$VITE_APP_NAME
COPY package*.json ./
RUN npm ci --ignore-scripts
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------- 3) Runtime ----------
FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache \
      nginx supervisor curl bash tzdata \
      icu-libs libzip libpng libjpeg-turbo freetype libpq oniguruma \
 && apk add --no-cache --virtual .build-deps \
      $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev \
      freetype-dev postgresql-dev oniguruma-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" \
      pdo_pgsql bcmath intl zip gd pcntl opcache exif mbstring \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del .build-deps

ENV TZ=Asia/Phnom_Penh
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
# strip Windows CRLF line endings, then make the entrypoint executable
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
      /etc/supervisor/conf.d/supervisord.conf \
      /etc/nginx/http.d/default.conf \
 && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache \
 && (php artisan package:discover --ansi || true)

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
  CMD curl -fs http://localhost:${PORT:-80}/up || exit 1

ENTRYPOINT ["entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
