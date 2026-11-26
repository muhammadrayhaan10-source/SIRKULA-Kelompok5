# Opsional (nilai tambah): image aplikasi SIRKULA dengan PHP 8.4 + ekstensi PostgreSQL
FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip git \
    && docker-php-ext-install pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app
RUN composer install --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p public/uploads/listing public/uploads/profil public/uploads/tukar \
    && chmod -R 775 storage bootstrap/cache public/uploads

EXPOSE 8000
CMD ["sh", "-c", "php artisan key:generate --force && php artisan migrate:fresh --seed --force && php artisan serve --host=0.0.0.0 --port=8000"]
