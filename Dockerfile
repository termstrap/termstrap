FROM php:8.4-cli-alpine

RUN apk add --no-cache \
        git \
        unzip \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libxml2-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" dom mbstring gd

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
