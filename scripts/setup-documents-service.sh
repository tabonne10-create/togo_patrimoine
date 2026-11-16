#!/usr/bin/env bash
# ============================================================
# TogoPatrim — Initialisation du documents-service (Laravel 12)
# À exécuter une seule fois, depuis Git Bash, à la racine du projet :
#   bash scripts/setup-documents-service.sh
# Prérequis : PHP 8.2+, Composer. auth-service (:8001) et
# patrimoine-service (:8002) doivent tourner pour les tests réels.
# ============================================================
set -euo pipefail

# Disque : squelette + cache Composer sur D: (C: presque plein)
export TMPDIR="${TMPDIR:-/d/tmp-devin}"
export COMPOSER_HOME="${COMPOSER_HOME:-/d/composer-home}"
mkdir -p "$TMPDIR" "$COMPOSER_HOME"

SERVICE_DIR="$(cd "$(dirname "$0")/../services/documents-service" && pwd)"
TMP_DIR="$(mktemp -d)/laravel-skeleton"

echo "==> Service : $SERVICE_DIR"

command -v composer >/dev/null 2>&1 || { echo "ERREUR : Composer requis."; exit 1; }
php -v | grep -q "PHP 8\." || { echo "ERREUR : PHP 8.2+ requis."; exit 1; }

echo "==> Création du projet Laravel 12 (squelette sur disque temporaire)..."
composer create-project "laravel/laravel:^12.0" "$TMP_DIR" --prefer-dist --no-interaction

echo "==> Fusion avec les fichiers custom (sans écraser)..."
cp -rn "$TMP_DIR"/. "$SERVICE_DIR"/

cd "$SERVICE_DIR"

# Supprimer la migration users par défaut du squelette (inutile ici)
rm -f database/migrations/0001_01_01_000000_create_users_table.php

# .env local : le squelette crée toujours un .env (sqlite), on l'écrase
# avec notre .env.example puis on adapte pour le mode local (hors Docker).
cp .env.example .env
sed -i 's/^DB_HOST=db-documents/DB_HOST=127.0.0.1/' .env
sed -i 's/^DB_PORT=5432/DB_PORT=5437/' .env
sed -i 's|^AUTH_SERVICE_URL=http://auth-service:8000|AUTH_SERVICE_URL=http://127.0.0.1:8001|' .env
sed -i 's|^PATRIMOINE_SERVICE_URL=http://patrimoine-service:8000|PATRIMOINE_SERVICE_URL=http://127.0.0.1:8002|' .env
php artisan key:generate --force

echo "==> Migration et seed de documents_db (db-documents doit tourner)..."
php artisan migrate:fresh --seed

echo ""
echo "==> documents-service initialisé !"
echo "    Lancement : php artisan serve --port=8005"
echo "    Tests     : php artisan test"
