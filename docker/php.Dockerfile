FROM php:8.4-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/swiperstore.ini

# Kepemilikan folder ini disalin ke volume saat pertama kali dibuat.
RUN mkdir -p /var/www/swiperstore/storage/uploads/listings /var/www/swiperstore/storage/trash /var/www/swiperstore/storage/sessions \
    && chown -R www-data:www-data /var/www/swiperstore/storage

WORKDIR /var/www/swiperstore
