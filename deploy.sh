#!/usr/bin/env bash
# Server-side deploy for Hostinger (run over SSH from the project folder).
# Pulls the latest code, installs PHP dependencies, migrates and caches.
set -euo pipefail

cd "$(dirname "$0")"

# The account's default CLI is PHP 8.2; use the same 8.3 that .htaccess selects.
if [ -x /opt/alt/php83/usr/bin/php ]; then
    export PATH="/opt/alt/php83/usr/bin:$PATH"
fi

if [ ! -f .env ]; then
    echo "Missing .env - copy .env.production.example to .env and fill in the database details first." >&2
    exit 1
fi

git fetch origin main
git reset --hard origin/main

COMPOSER="composer"
if ! command -v composer >/dev/null 2>&1; then
    [ -f composer.phar ] || curl -sS https://getcomposer.org/installer | php -- --quiet
    COMPOSER="php composer.phar"
fi

$COMPOSER install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

php artisan down --retry=15 || true
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan up

echo "Deployed $(git rev-parse --short HEAD)"
