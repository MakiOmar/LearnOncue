#!/bin/bash
set -euo pipefail

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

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

install_composer() {
  local tmp expected actual
  tmp="$(mktemp -d)"
  curl -fsSL https://getcomposer.org/installer -o "$tmp/composer-setup.php"
  expected="$(curl -fsSL https://composer.github.io/installer.sig)"
  actual="$(php -r "echo hash_file('sha384', '$tmp/composer-setup.php');")"
  if [ "$expected" != "$actual" ]; then
    echo "Composer installer checksum mismatch." >&2
    rm -rf "$tmp"
    exit 1
  fi
  php "$tmp/composer-setup.php" --install-dir="$tmp" --filename=composer
  if [ "$(id -u)" -eq 0 ]; then
    mv "$tmp/composer" /usr/local/bin/composer
  else
    sudo mv "$tmp/composer" /usr/local/bin/composer
  fi
  chmod +x /usr/local/bin/composer
  rm -rf "$tmp"
}

if ! command -v composer >/dev/null 2>&1; then
  install_composer
fi

if ! command -v node >/dev/null 2>&1; then
  echo "Node.js is required for the dashboard and public site builds." >&2
  exit 1
fi

php -v
composer --version
node -v
npm -v
