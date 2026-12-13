#!/bin/sh
set -e

composer install --no-interaction --no-progress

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
grep -q '^APP_KEY=.' .env || php artisan key:generate --no-interaction
ensure_secret MIAMZY_DEMO_PASSWORD 12
ensure_secret JWT_SECRET 32

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
DB_DATABASE=testing php artisan migrate --force --no-interaction
