#!/bin/bash
set -e

DOMAIN_DIR="$HOME/domains/domainanda.go.id"
APP_DIR="$DOMAIN_DIR/ptsp"
PUB_DIR="$DOMAIN_DIR/public_html/ptsp"

cd "$APP_DIR"
git pull origin main
composer install --no-dev --optimize-autoloader

# Sinkronkan asset publik (build, images, dll) TANPA menimpa index.php & storage
cp -rf public/build "$PUB_DIR/" 2>/dev/null || true
cp -rf public/images "$PUB_DIR/" 2>/dev/null || true
cp -rf public/css "$PUB_DIR/" 2>/dev/null || true
cp -rf public/js "$PUB_DIR/" 2>/dev/null || true

# Pastikan izin file upload tetap 755/644
find "$APP_DIR/storage/app/public" -type d -exec chmod 755 {} \; 2>/dev/null || true
find "$APP_DIR/storage/app/public" -type f -exec chmod 644 {} \; 2>/dev/null || true

php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize

echo "Deployment PTSP selesai!"