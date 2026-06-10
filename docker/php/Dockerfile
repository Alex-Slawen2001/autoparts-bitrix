FROM php:8.2-fpm

# Зависимости
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libcurl4-openssl-dev \
    libicu-dev \
    unzip zip git curl \
    && rm -rf /var/lib/apt/lists/*

# PHP-расширения, нужные Битрикс
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install \
    gd \
    pdo \
    pdo_mysql \
    mysqli \
    mbstring \
    zip \
    opcache \
    exif \
    intl \
    soap \
    sockets \
    bcmath

# Настройки PHP для Битрикс
RUN echo "memory_limit = 256M"          >> /usr/local/etc/php/php.ini \
 && echo "max_execution_time = 300"     >> /usr/local/etc/php/php.ini \
 && echo "upload_max_filesize = 128M"   >> /usr/local/etc/php/php.ini \
 && echo "post_max_size = 128M"         >> /usr/local/etc/php/php.ini \
 && echo "short_open_tag = On"          >> /usr/local/etc/php/php.ini \
 && echo "date.timezone = Europe/Moscow" >> /usr/local/etc/php/php.ini \
 && echo "opcache.enable = 1"           >> /usr/local/etc/php/php.ini \
 && echo "opcache.memory_consumption = 128" >> /usr/local/etc/php/php.ini\
 && echo "opcache.revalidate_freq = 0"    >> /usr/local/etc/php/php.ini \
 && echo "opcache.validate_timestamps = 1" >> /usr/local/etc/php/php.ini

WORKDIR /var/www/html
