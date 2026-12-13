#!/bin/sh
set -e

ensure_secret() {
    grep -q "^$1=." .env && return
    value=$(php -r "echo bin2hex(random_bytes($2));")
    if grep -q "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$value|" .env
    else
        printf '%s=%s\n' "$1" "$value" >> .env
    fi
}

[ -f .env ] || cp .env.example .env
chmod 600 .env
ensure_secret DB_PASSWORD 24
ensure_secret JWT_SECRET 32
ensure_secret MIAMZY_DEMO_PASSWORD 12

chmod 700 docker/secrets
(umask 077 && sed -n 's/^DB_PASSWORD=//p' .env | tr -d '\n' > docker/secrets/db_password)
