# syntax=docker/dockerfile:1
# Sistem Pembekal - PHP 8.5.13 + Apache (Debian trixie)

############################
# Stage 1: composer deps (production only)
############################
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist \
        --optimize-autoloader --classmap-authoritative --ignore-platform-req=ext-*

############################
# Stage 1b: aset frontend (Tailwind CSS + SweetAlert2)
############################
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY scripts ./scripts
COPY resources ./resources
COPY app/Views ./app/Views
RUN npm run build

############################
# Stage 2: base runtime
############################
FROM php:8.5.13-apache AS base

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    TZ=Asia/Kuala_Lumpur

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        tzdata unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" intl mysqli pdo_mysql zip gd \
 && rm -rf /var/lib/apt/lists/*

# Apache: modul & konfigurasi keselamatan
RUN a2enmod rewrite headers \
 && a2dissite 000-default
COPY docker/apache/pembekal.conf /etc/apache2/sites-available/pembekal.conf
COPY docker/apache/security.conf /etc/apache2/conf-available/security.conf
RUN a2ensite pembekal && a2enconf security

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-pembekal.ini

WORKDIR /var/www/html

############################
# Stage 3: development (source di-mount dari host)
############################
FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN cp /usr/local/etc/php/php.ini-development /usr/local/etc/php/php.ini
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/zz-pembekal-dev.ini

############################
# Stage 4: production (source dibake ke dalam image)
############################
FROM base AS prod
RUN cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/zz-pembekal-prod.ini
COPY --chown=root:root . /var/www/html
COPY --from=vendor --chown=root:root /app/vendor /var/www/html/vendor
COPY --from=assets --chown=root:root /app/public/assets/css /var/www/html/public/assets/css
COPY --from=assets --chown=root:root /app/public/assets/js /var/www/html/public/assets/js
COPY --from=assets --chown=root:root /app/public/assets/vendor /var/www/html/public/assets/vendor
COPY --from=assets --chown=root:root /app/public/assets/fonts /var/www/html/public/assets/fonts
# Kod read-only untuk www-data; hanya writable/ boleh ditulis
RUN rm -rf /var/www/html/docker /var/www/html/tests /var/www/html/resources /var/www/html/scripts /var/www/html/package*.json \
 && chown -R www-data:www-data /var/www/html/writable \
 && find /var/www/html/writable -type d -exec chmod 750 {} \;
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/") === false ? 1 : 0);'
