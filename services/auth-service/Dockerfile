# auth-service — TogoPatrim
# Laravel 12 + PHP 8.2 + PostgreSQL (via pdo_pgsql)
FROM php:8.2-cli

# Dépendances système : git (composer), unzip, et la lib PostgreSQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copie du code source (le dossier services/auth-service = racine du projet Laravel)
COPY . .

# Installation des dépendances PHP (production)
RUN composer install --no-dev --optimize-autoloader --no-interaction

EXPOSE 8000

# Démarre le serveur Laravel sur le port 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
