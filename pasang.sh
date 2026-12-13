#!/bin/sh
cd "$(dirname "$0")" || exit 1
if [ ! -f .env ]; then cp .env.example .env; php artisan key:generate --force; fi
[ -f database/database.sqlite ] || touch database/database.sqlite
php artisan migrate --force
php artisan optimize:clear
php artisan rapor:periksa
echo "Selesai. Jalankan server dengan: php artisan serve"
