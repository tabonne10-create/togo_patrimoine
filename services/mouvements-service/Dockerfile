# Image PHP 8.2 + extensions PostgreSQL pour le mouvements-service
FROM php:8.2-cli-alpine

# Dépendances système + extension pgsql
RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    zip \
    unzip \
    curl \
    && docker-php-ext-install pdo_pgsql

WORKDIR /var/www/html

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Dépendances d'abord (cache de couches)
COPY composer.json composer.lock* ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-autoloader

# Code de l'application
COPY . .
RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi

# Clé applicative au runtime via .env / variables d'environnement
EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
