#!/bin/bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export COMPOSER_ALLOW_SUPERUSER=1

cd "$ROOT/backend"
if [ ! -f .env ]; then
  cp .env.example .env
fi
composer install --no-interaction --prefer-dist
if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --ansi
fi
mkdir -p database
touch database/database.sqlite

cd "$ROOT/frontend"
if [ ! -f .env ]; then
  cp .env.example .env
fi
npm ci

cd "$ROOT/public-website"
npm ci
