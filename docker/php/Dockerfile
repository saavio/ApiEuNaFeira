FROM php:8.3-fpm

# Dependências de sistema
# $PHPIZE_DEPS traz autoconf/gcc/make etc., necessários para compilar
# extensões via PECL (ex.: redis).
RUN apt-get update && apt-get install -y \
        $PHPIZE_DEPS \
        git curl zip unzip \
        libpng-dev libonig-dev libxml2-dev libzip-dev \
        default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# Extensões PHP necessárias ao Laravel + MySQL/MariaDB
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Extensão Redis (PECL) — atualiza o canal antes de instalar
RUN pecl channel-update pecl.php.net \
    && pecl install redis \
    && docker-php-ext-enable redis

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
