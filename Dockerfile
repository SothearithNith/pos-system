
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
# 2. FRONTEND ASSETS (NODE 22 + VITE + TAILWIND)
# ==========================================================
FROM node:22-slim AS assets

WORKDIR /app

ENV NODE_OPTIONS="--max-old-space-size=2048"

COPY package*.json ./

RUN npm ci --no-audit --no-fund

COPY . .

# Copy Composer dependencies only if your Vite configuration
# requires Laravel's vendor directory.
# COPY --from=vendor /app/vendor ./vendor

RUN npm run build


# ==========================================================
# 3. PHP 8.4 + NGINX + SUPERVISOR RUNTIME
# ==========================================================
FROM php:8.4-fpm-alpine AS app

# ----------------------------------------------------------
# System packages and PHP extensions
# ----------------------------------------------------------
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


# ----------------------------------------------------------
# Environment
# ----------------------------------------------------------
ENV TZ=Asia/Phnom_Penh

WORKDIR /var/www/html


# ----------------------------------------------------------
# PHP configuration
# ----------------------------------------------------------
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini


# ----------------------------------------------------------
# Nginx configuration
# ----------------------------------------------------------
COPY docker/nginx.conf /etc/nginx/http.d/default.conf


# ----------------------------------------------------------
# Supervisor configuration
# ----------------------------------------------------------
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf


# ----------------------------------------------------------
# Entrypoint
# ----------------------------------------------------------
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' \
      /usr/local/bin/entrypoint.sh \
      /etc/supervisor/conf.d/supervisord.conf \
      /etc/nginx/http.d/default.conf \
 && chmod +x /usr/local/bin/entrypoint.sh


# ----------------------------------------------------------
# Application source
# ----------------------------------------------------------
COPY --chown=www-data:www-data . .


# ----------------------------------------------------------
# Composer dependencies
# ----------------------------------------------------------
COPY --from=vendor \
     --chown=www-data:www-data \
     /app/vendor ./vendor


# ----------------------------------------------------------
# Vite production assets
# ----------------------------------------------------------
COPY --from=assets \
     --chown=www-data:www-data \
     /app/public/build ./public/build


# ----------------------------------------------------------
# Laravel storage and cache permissions
# ----------------------------------------------------------
RUN mkdir -p \
      storage/framework/cache \
      storage/framework/sessions \
      storage/framework/views \
      storage/logs \
      bootstrap/cache \
 && chown -R www-data:www-data \
      storage \
      bootstrap/cache \
 && chmod -R ug+rwX \
      storage \
      bootstrap/cache


# ----------------------------------------------------------
# Laravel package discovery
# ----------------------------------------------------------
RUN php artisan package:discover --ansi || true


# ==========================================================
# 4. PORT AND HEALTH CHECK
# ==========================================================
EXPOSE 80

HEALTHCHECK --interval=30s \
            --timeout=5s \
            --start-period=40s \
            --retries=3 \
    CMD curl -fs http://localhost:${PORT:-80}/up || exit 1


# ==========================================================
# 5. START APPLICATION
# ==========================================================
ENTRYPOINT ["entrypoint.sh"]

CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
