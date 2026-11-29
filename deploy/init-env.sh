#!/usr/bin/env bash
# TogoPatrim — initialise les secrets de production (à lancer UNE fois sur le serveur)
# Usage : bash deploy/init-env.sh
# Génère des mots de passe DB et des APP_KEY aléatoires dans deploy/env/*.env
# (les fichiers .env réels ne sont jamais commités — voir .gitignore).
set -euo pipefail
cd "$(dirname "$0")/.."

SERVICES="auth-service patrimoine-service inventaire-service mouvements-service documents-service"

for svc in $SERVICES; do
  envfile="deploy/env/$svc.env"
  dbenv="deploy/env/db-$svc.env"

  # copie les templates si les .env n'existent pas encore
  [ -f "$envfile" ] || cp "$envfile.example" "$envfile"
  [ -f "$dbenv" ]   || cp "$dbenv.example" "$dbenv"

  # ne régénère que si des placeholders CHANGE_ME_ME subsistent
  if grep -q "CHANGE_ME_ME" "$envfile" "$dbenv"; then
    pass=$(openssl rand -hex 16)
    key="base64:$(openssl rand -base64 32)"
    sed -i -e "s|^APP_KEY=.*|APP_KEY=$key|" -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$pass|" "$envfile"
    sed -i "s|^POSTGRES_PASSWORD=.*|POSTGRES_PASSWORD=$pass|" "$dbenv"
    echo "[$svc] secrets générés"
  else
    echo "[$svc] déjà initialisé — ignoré"
  fi
done

echo "Terminé. deploy/env/*.env contient les secrets de production."
