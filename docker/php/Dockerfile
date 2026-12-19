ARG PHP_IMAGE=php:8.4-cli-bookworm
FROM ${PHP_IMAGE}

RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl unzip libpq-dev libzip-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install -j"$(nproc)" pdo_pgsql bcmath intl zip pcntl

RUN pecl install redis \
    && docker-php-ext-enable redis \
    && php -r 'exit(in_array("pgsql", PDO::getAvailableDrivers(), true) && extension_loaded("redis") ? 0 : 1);'

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
