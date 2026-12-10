#!/bin/sh
set -e

composer install --no-interaction --no-progress

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=.' .env || php artisan key:generate --no-interaction

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
DB_DATABASE=testing php artisan migrate --force --no-interaction
