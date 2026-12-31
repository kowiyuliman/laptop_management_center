# ==============================================================================
# Stage 1: Build Frontend Assets (Vue 3 + Inertia + Tailwind v4) & Node Runtime
# ==============================================================================
FROM node:20-bookworm-slim AS frontend

WORKDIR /build

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
COPY public ./public

RUN rm -f public/hot && npm run build && npm prune --omit=dev

# ==============================================================================
# Stage 2: Install PHP Composer Dependencies
# ==============================================================================
FROM composer:2 AS vendor

WORKDIR /build

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ==============================================================================
# Stage 3: Unified Production Runtime (Nginx + PHP 8.3-FPM + Node 20 + Workers)
# ==============================================================================
FROM php:8.3-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive \
    TZ=Asia/Jakarta

# Install OS packages & PHP extensions required by Laravel 12, Wallpaper GD, & Supervisor
RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        supervisor \
        ca-certificates \
        curl \
        unzip \
        tzdata \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libpq-dev \
    && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pdo_mysql \
        mbstring \
        gd \
        zip \
        bcmath \
        intl \
        pcntl \
        exif \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

# Copy Node.js 20 binary from official Debian Bookworm Node image (used by meshctrl.cjs)
COPY --from=frontend /usr/local/bin/node /usr/local/bin/node

WORKDIR /var/www/html

# Copy application source
COPY . /var/www/html

# Copy built Composer vendor, Vite production assets, and runtime node_modules (ws, minimist)
COPY --from=vendor /build/vendor /var/www/html/vendor
COPY --from=frontend /build/public/build /var/www/html/public/build
COPY --from=frontend /build/node_modules /var/www/html/node_modules

# Verify Node.js & MeshCtrl runtime modules at image build time
RUN /usr/local/bin/node -v \
    && /usr/local/bin/node -e "require('./node_modules/ws'); require('./node_modules/minimist');"

# Copy Nginx, PHP-FPM, Supervisor, and Entrypoint configurations
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-lmc.ini
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize line endings (CRLF -> LF safe), clear dev bootstrap cache, and discover prod packages
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && rm -f /var/www/html/public/hot /var/www/html/bootstrap/cache/*.php \
    && mkdir -p \
        /var/www/html/storage/app/public \
        /var/www/html/storage/app/private/wallpapers/optimized \
        /var/www/html/storage/app/private/scripts \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
        /run/php \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
