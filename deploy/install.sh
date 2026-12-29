#!/usr/bin/env bash
# Instalasi pertama kali di VPS Ubuntu 22.04/24.04.
#
# Cara pakai (setelah kode proyek diunggah ke APP_DIR):
#   sudo DOMAIN=dashboard.example.com DB_PASS='password-kuat' ./deploy/install.sh
#
# Variabel opsional: APP_DIR, PHP_VERSION, DB_NAME, DB_USER, DB_PASS, DOMAIN.
# Skrip ini AMAN dijalankan hanya sekali: ia menjalankan migrate --seed,
# sehingga data Excel yang sudah diunggah pengguna akan tertimpa jika diulang.
# Untuk update kode selanjutnya gunakan deploy/deploy.sh.

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/dashboard_sanmedica}"
DOMAIN="${DOMAIN:-CHANGE_ME_DOMAIN}"
PHP_VERSION="${PHP_VERSION:-8.4}"
DB_NAME="${DB_NAME:-sanmedica_keu}"
DB_USER="${DB_USER:-sanmedica}"
DB_PASS="${DB_PASS:-CHANGE_ME_STRONG_PASSWORD}"
WWW_USER="www-data"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo ./deploy/install.sh" >&2
    exit 1
fi

if [[ "${DOMAIN}" == "CHANGE_ME_DOMAIN" || "${DB_PASS}" == "CHANGE_ME_STRONG_PASSWORD" ]]; then
    echo "Set DOMAIN dan DB_PASS sebelum menjalankan skrip ini." >&2
    exit 1
fi

if [[ ! -f "${APP_DIR}/artisan" || ! -f "${APP_DIR}/deploy/nginx.conf" ]]; then
    echo "Unggah seluruh proyek (termasuk folder deploy/) ke ${APP_DIR} terlebih dahulu." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

echo "==> 1/9 Paket sistem"
apt-get update -y
apt-get install -y \
    software-properties-common ca-certificates curl gnupg unzip git \
    nginx mysql-server certbot python3-certbot-nginx composer
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y \
    "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" \
    "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" \
    "php${PHP_VERSION}-zip" "php${PHP_VERSION}-gd" "php${PHP_VERSION}-intl" \
    "php${PHP_VERSION}-bcmath"

echo "==> 2/9 Batas upload PHP-FPM"
cp "${APP_DIR}/deploy/php-fpm.ini" "/etc/php/${PHP_VERSION}/fpm/conf.d/99-sanmedica.ini"

echo "==> 3/9 Database MySQL ${DB_NAME}"
# Escape karakter khusus agar aman di dalam pernyataan SQL.
DB_PASS_SQL="${DB_PASS//\\/\\\\}"
DB_PASS_SQL="${DB_PASS_SQL//\'/\\\'}"
mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS_SQL}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS_SQL}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> 4/9 File .env production"
export APP_DIR DOMAIN DB_NAME DB_USER DB_PASS
if [[ ! -f "${APP_DIR}/.env" ]]; then
    python3 - <<'PY'
import os
from pathlib import Path

root = Path(os.environ["APP_DIR"])
text = (root / "deploy" / ".env.production.example").read_text(encoding="utf-8")
for key in ("DOMAIN", "DB_NAME", "DB_USER", "DB_PASS"):
    text = text.replace(f"__{key}__", os.environ[key])
(root / ".env").write_text(text, encoding="utf-8")
PY
fi
chown root:"${WWW_USER}" "${APP_DIR}/.env"
chmod 640 "${APP_DIR}/.env"

echo "==> 5/9 Composer dependencies"
cd "${APP_DIR}"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

echo "==> 6/9 Migrasi + seed data awal"
php artisan migrate --seed --force --no-interaction

echo "==> 7/9 Izin direktori & cache Laravel"
chown -R "${WWW_USER}:${WWW_USER}" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
php artisan optimize --no-interaction

echo "==> 8/9 Konfigurasi Nginx"
sed \
    -e "s|__DOMAIN__|${DOMAIN}|g" \
    -e "s|__APP_DIR__|${APP_DIR}|g" \
    -e "s|__PHP_FPM_SOCKET__|/run/php/php${PHP_VERSION}-fpm.sock|g" \
    "${APP_DIR}/deploy/nginx.conf" > /etc/nginx/sites-available/sanmedica
ln -sfn /etc/nginx/sites-available/sanmedica /etc/nginx/sites-enabled/sanmedica
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now "php${PHP_VERSION}-fpm" nginx mysql
systemctl restart "php${PHP_VERSION}-fpm"
systemctl reload nginx

echo "==> 9/9 HTTPS Let's Encrypt (pastikan DNS ${DOMAIN} sudah mengarah ke VPS)"
certbot --nginx \
    -d "${DOMAIN}" \
    --non-interactive --agree-tos --register-unsafely-without-email --redirect
systemctl enable --now certbot.timer
systemctl reload nginx

echo
echo "Selesai. Cek: https://${DOMAIN}/"
echo "Uji pembaruan sertifikat: sudo certbot renew --dry-run"
echo "Log aplikasi: ${APP_DIR}/storage/logs/laravel.log"
