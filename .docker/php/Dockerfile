FROM php:8.2-fpm-alpine

RUN apk add --no-cache git unzip libpq-dev icu-dev \
    && docker-php-ext-install intl pdo_pgsql pgsql pcntl

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer
