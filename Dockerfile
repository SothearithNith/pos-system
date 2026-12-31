
# syntax=docker/dockerfile:1

# ==========================================================
# 1. COMPOSER DEPENDENCIES
# ==========================================================
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-req='ext-*'

COPY . .

RUN composer dump-autoload \
    --optimize \
    --no-dev \
    --no-scripts \
    --ignore-platform-req='ext-*'


# ==========================================================
# 2. FRONTEND ASSETS
# ==========================================================
FROM node:22-slim AS assets

WORKDIR /app

ENV NODE_OPTIONS="--max-old-space-size=2048"

COPY package*.json ./

RUN npm ci --no-audit --no-fund

COPY . .

RUN npm run build


# ==========================================================
# 3. PHP 8.4 RUNTIME
# ==========================================================
FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache \
      nginx \
      supervisor \
      curl \
      bash \
      tzdata \
      icu-libs \
      libzip \
      libpng \
      libjpeg-turbo \
      freetype \
      libpq \
      oniguruma \
 && apk add --no-cache --virtual .build-deps \
      $PHPIZE_DEPS \
      icu-dev \
      libzip-dev \
      libpng-dev \
      libjpeg-turbo-dev \
      freetype-dev \
      postgresql-dev \
      oniguruma-dev \
 && docker-php-ext-configure gd \
      --with-freetype \
      --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" \
      pdo_pgsql \
      bcmath \
      intl \
      zip \
      gd \
      pcntl \
      opcache \
      exif \
      mbstring \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del .build-deps \
 && rm -rf /tmp/pear /var/cache/apk/*

ENV TZ=Asia/Phnom_Penh

WORKDIR /var/www/html


# ==========================================================
# 4. PHP CONFIGURATION
# ==========================================================
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini


# ==========================================================
# 5. NGINX CONFIGURATION
# ==========================================================
COPY docker/nginx.conf /etc/nginx/http.d/default.conf


# ==========================================================
# 6. SUPERVISOR CONFIGURATION
# ==========================================================
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf


# ==========================================================
# 7. ENTRYPOINT
# ==========================================================
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i '1s/^\xEF\xBB\xBF//' /usr/local/bin/entrypoint.sh \
 && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
 && sed -i 's/\r$//' /etc/supervisor/conf.d/supervisord.conf \
 && sed -i 's/\r$//' /etc/nginx/http.d/default.conf \
 && chmod 755 /usr/local/bin/entrypoint.sh


# ==========================================================
# 8. APPLICATION SOURCE
# ==========================================================
COPY --chown=www-data:www-data . .


# ==========================================================
# 9. COMPOSER DEPENDENCIES
# ==========================================================
COPY --from=vendor \
     --chown=www-data:www-data \
     /app/vendor ./vendor


# ==========================================================
# 10. VITE ASSETS
# ==========================================================
COPY --from=assets \
     --chown=www-data:www-data \
     /app/public/build ./public/build


# ==========================================================
# 11. STORAGE AND PERMISSIONS
# ==========================================================
RUN mkdir -p \
      storage/framework/cache \
      storage/framework/sessions \
      storage/framework/views \
      storage/logs \
      storage/app/public \
      storage/app/private \
      bootstrap/cache \
      /run/nginx \
 && chown -R www-data:www-data \
      storage \
      bootstrap/cache \
 && chmod -R ug+rwX \
      storage \
      bootstrap/cache


# ==========================================================
# 12. LARAVEL PACKAGE DISCOVERY
# ==========================================================
RUN php artisan package:discover --ansi


# ==========================================================
# 13. PORT AND HEALTH CHECK
# ==========================================================
EXPOSE 80

HEALTHCHECK --interval=30s \
            --timeout=5s \
            --start-period=40s \
            --retries=3 \
    CMD curl -fs "http://127.0.0.1:${PORT:-80}/up" || exit 1


# ==========================================================
# 14. START APPLICATION
# ==========================================================
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

CMD ["supervisord", "-n", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
