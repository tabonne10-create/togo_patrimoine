# syntax=docker/dockerfile:1
# ---------- Étape 1 : dépendances Composer ----------
FROM php:8.3-cli-alpine AS vendor

RUN apk add --no-cache $PHPIZE_DEPS postgresql-dev git unzip \
    && docker-php-ext-install pdo_pgsql \
    && apk del $PHPIZE_DEPS

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# ---------- Étape 2 : image finale ----------
FROM php:8.3-cli-alpine

RUN apk add --no-cache postgresql-dev git unzip \
    && docker-php-ext-install pdo_pgsql \
    && apk del $PHPIZE_DEPS

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi || true

# Répertoires de stockage nécessaires
RUN mkdir -p storage/app/documents storage/app/private storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

EXPOSE 8000

CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
