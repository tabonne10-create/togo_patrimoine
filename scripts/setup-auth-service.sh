#!/usr/bin/env bash
# ============================================================
# TogoPatrim — Initialisation du auth-service (Laravel 12)
# À exécuter une seule fois, depuis Git Bash.
# Prérequis : PHP 8.2+, Composer, Git.
# ============================================================
set -euo pipefail

SERVICE_DIR="$(cd "$(dirname "$0")/../services/auth-service" && pwd)"
TMP_DIR="$(mktemp -d)/laravel-skeleton"

echo "==> Service : $SERVICE_DIR"

# 1. Générer le squelette Laravel 12 dans un dossier temporaire
if ! command -v composer >/dev/null 2>&1; then
  echo "ERREUR : Composer n'est pas installé. https://getcomposer.org"
  exit 1
fi
php -v | grep -q "PHP 8\." || { echo "ERREUR : PHP 8.2+ requis."; exit 1; }

echo "==> Création du projet Laravel 12 (peut prendre quelques minutes)..."
composer create-project "laravel/laravel:^12.0" "$TMP_DIR" --prefer-dist --no-interaction

# 2. Copier les fichiers du squelette SANS écraser nos fichiers custom
#    (nos fichiers existent déjà : app/, routes/api.php, bootstrap/app.php...)
echo "==> Fusion avec les fichiers custom du service..."
cp -rn "$TMP_DIR"/. "$SERVICE_DIR"/

# 3. Installer Sanctum (authentification par token)
cd "$SERVICE_DIR"
echo "==> Installation de Laravel Sanctum..."
composer require laravel/sanctum --no-interaction

# Publier la migration Sanctum et l'adapter aux UUID (nos modèles utilisent HasUuids)
php artisan vendor:publish --tag=sanctum-migrations --force
# morphs -> uuidMorphs (tokenable_id doit accepter les UUID)
find database/migrations -name "*personal_access_tokens*" -exec sed -i 's/\$table->morphs(.tokenable.)/$table->uuidMorphs('"'"'tokenable'"'"')/' {} \;

# 4. Configuration locale
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate
fi

# 5. Migrations + seeders (nécessite la base db-auth démarrée : docker compose up -d db-auth)
echo "==> Migration et seed de la base auth_db..."
php artisan migrate --seed

echo ""
echo "==> auth-service initialisé avec succès !"
echo "    Lancement : php artisan serve --port=8001"
echo "    Tests     : php artisan test"
