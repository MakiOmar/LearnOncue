#!/bin/bash
set -euo pipefail

export DEBIAN_FRONTEND=noninteractive

sudo apt-get update
sudo apt-get install -y --no-install-recommends \
  php-cli \
  php-sqlite3 \
  php-mbstring \
  php-xml \
  php-curl \
  php-zip \
  php-gd \
  php-bcmath \
  php-intl \
  unzip \
  git \
  curl

if ! command -v composer >/dev/null 2>&1; then
  curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/tmp --filename=composer-setup.php
  sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

if ! command -v node >/dev/null 2>&1; then
  echo "Node.js is required for the dashboard and public site builds." >&2
  exit 1
fi

php -v
composer --version
node -v
npm -v
