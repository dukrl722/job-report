# syntax=docker/dockerfile:1

FROM php:8.5-cli-alpine AS base

RUN apk add --no-cache icu-libs libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" intl zip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini

WORKDIR /app

FROM base AS dev

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && pecl install pcov xdebug \
    && docker-php-ext-enable pcov xdebug \
    && apk del .build-deps

COPY docker/php/development.ini /usr/local/etc/php/conf.d/zzz-development.ini

FROM base AS prod

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY src ./src
RUN composer dump-autoload --no-dev --classmap-authoritative
