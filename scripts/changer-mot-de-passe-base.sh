#!/bin/sh
# Remplace le mot de passe de la base par un mot de passe aléatoire, sans perdre les données.
# Pour une installation créée avant la génération automatique (ancien mot de passe par défaut).
set -eu
cd "$(dirname "$0")/.."

user=$(sed -n 's/^DB_USERNAME=//p' .env)
password=$(docker compose exec -T app php -r 'echo bin2hex(random_bytes(24));')

printf 'ALTER ROLE "%s" PASSWORD '"'"'%s'"'"';\n' "$user" "$password" | docker compose exec -T db psql -q -U "$user" -d postgres
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$password|" .env
(umask 077 && printf '%s' "$password" > docker/secrets/db_password)
docker compose restart app scheduler
echo "Mot de passe de la base remplacé (${#password} caractères), enregistré dans .env et docker/secrets/db_password."
