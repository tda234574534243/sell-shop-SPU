FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" curl gd mysqli \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html/sell-shop-SPU

RUN mkdir -p \
        /var/www/app-secrets \
        /var/www/html/sell-shop-SPU/logs \
        /var/www/html/sell-shop-SPU/media/image/Product_img \
        /var/www/html/sell-shop-SPU/media/image/avatars \
        /var/www/html/sell-shop-SPU/media/image/uploads \
    && chown root:www-data /var/www/html/sell-shop-SPU \
    && chmod 775 /var/www/html/sell-shop-SPU \
    && chown -R www-data:www-data \
        /var/www/html/sell-shop-SPU/logs \
        /var/www/html/sell-shop-SPU/media/image/Product_img \
        /var/www/html/sell-shop-SPU/media/image/avatars \
        /var/www/html/sell-shop-SPU/media/image/uploads \
        /var/www/html/sell-shop-SPU/public/DATA \
        /var/www/app-secrets
