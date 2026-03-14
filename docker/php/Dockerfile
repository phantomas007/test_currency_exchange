FROM php:8.5-fpm-alpine

# pdo_mysql and zip are not bundled in the base image — compile them.
# mbstring, opcache, curl, json are already built into php:8.5-fpm-alpine.
RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libzip-dev \
    && docker-php-ext-install pdo_mysql zip \
    && apk del .build-deps \
    && apk add --no-cache \
        bash \
        curl \
        ca-certificates \
        libzip

# PHP configuration
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]
