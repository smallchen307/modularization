FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    git curl libpng-dev libxml2-dev zip unzip oniguruma-dev icu-dev \
    libzip-dev autoconf g++ make mysql-client

RUN docker-php-ext-install pdo pdo_mysql bcmath mbstring exif gd intl zip pcntl sockets

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
