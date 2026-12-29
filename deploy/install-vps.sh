#!/usr/bin/env bash
# Instalasi untuk VPS 76.13.193.111 (Ubuntu 22.04, shared Nginx, PHP 8.3,
# MySQL 8.0 berjalan di container Docker "mysql80" pada port 3307).
#
# Berbeda dengan deploy/install.sh (untuk VPS bersih), skrip ini:
#   - TIDAK memasang mysql-server / PPA / menghapus site default Nginx.
#   - Hanya menambah ekstensi PHP yang masih kurang + drop-in ini FPM.
#   - Membuat database di dalam container MySQL yang sudah ada.
#
# Cara pakai (git clone):
#   git clone https://github.com/roundsee/sanmedica_dashboard.git /var/www/sanmedica.ytic.org
#   sudo DOMAIN=sanmedica.ytic.org DB_PASS='password-kuat' bash /var/www/sanmedica.ytic.org/deploy/install-vps.sh
#
# Mode database (DB_BOOTSTRAP):
#   new-container -> buat container MySQL 8 khusus di 127.0.0.1:${DB_PORT}
#   container     -> pakai container existing, buat DB/user lewat root (default)
#   external      -> DB sudah disiapkan, lewati pembuatan
#
# Variabel opsional: APP_DIR, DOMAIN, PHP_VERSION, DB_BOOTSTRAP, DB_CONTAINER,
#                    DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_ROOT_PASS,
#                    SKIP_CERTBOT, REPO_URL, BRANCH.

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/sanmedica.ytic.org}"
DOMAIN="${DOMAIN:-sanmedica.ytic.org}"
PHP_VERSION="${PHP_VERSION:-8.4}"
PHP_BIN="${PHP_BIN:-/usr/bin/php${PHP_VERSION}}"
DB_BOOTSTRAP="${DB_BOOTSTRAP:-container}"
DB_CONTAINER="${DB_CONTAINER:-mysql80}"
DB_PORT="${DB_PORT:-3307}"
DB_ROOT_PASS="${DB_ROOT_PASS:-$(openssl rand -hex 16)}"
DB_NAME="${DB_NAME:-sanmedica_keu}"
DB_USER="${DB_USER:-sanmedica}"
DB_PASS="${DB_PASS:-CHANGE_ME_STRONG_PASSWORD}"
SKIP_CERTBOT="${SKIP_CERTBOT:-0}"
WWW_USER="www-data"
ARCHIVE="/tmp/sanmedica-deploy.tar.gz"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo bash deploy/install-vps.sh" >&2
    exit 1
fi

if [[ "${DB_PASS}" == "CHANGE_ME_STRONG_PASSWORD" ]]; then
    echo "Set DB_PASS sebelum menjalankan skrip ini." >&2
    exit 1
fi

echo "==> 1/9 Sumber kode di ${APP_DIR}"
if [[ ! -f "${APP_DIR}/artisan" ]]; then
    if [[ -n "${REPO_URL:-}" ]]; then
        git clone --depth=1 --branch "${BRANCH:-main}" "${REPO_URL}" "${APP_DIR}"
    elif [[ -f "${ARCHIVE}" ]]; then
        mkdir -p "${APP_DIR}"
        tar -xzf "${ARCHIVE}" -C "${APP_DIR}"
    else
        echo "Clone repo ke ${APP_DIR}, set REPO_URL, atau unggah ${ARCHIVE}." >&2
        exit 1
    fi
fi

if [[ ! -f "${APP_DIR}/artisan" || ! -f "${APP_DIR}/deploy/nginx.conf" ]]; then
    echo "Isi proyek tidak lengkap di ${APP_DIR}." >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
export COMPOSER_ALLOW_SUPERUSER=1

echo "==> 2/9 PHP ${PHP_VERSION} + ekstensi (gd, intl)"
if [[ ! -x "${PHP_BIN}" ]]; then
    apt-get update -y
    apt-get install -y \
        "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" \
        "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" \
        "php${PHP_VERSION}-zip" "php${PHP_VERSION}-gd" "php${PHP_VERSION}-intl" \
        "php${PHP_VERSION}-bcmath"
fi
NEEDS_INSTALL=0
for ext in gd intl; do
    if ! "${PHP_BIN}" -m | grep -qi "^${ext}$"; then
        NEEDS_INSTALL=1
    fi
done
if [[ "${NEEDS_INSTALL}" == "1" ]]; then
    apt-get update -y
    apt-get install -y "php${PHP_VERSION}-gd" "php${PHP_VERSION}-intl"
fi
"${PHP_BIN}" -v | head -1

echo "==> 3/9 Batas upload PHP-FPM"
cp "${APP_DIR}/deploy/php-fpm.ini" "/etc/php/${PHP_VERSION}/fpm/conf.d/99-sanmedica.ini"
systemctl restart "php${PHP_VERSION}-fpm"

echo "==> 4/9 Database ${DB_NAME} (mode: ${DB_BOOTSTRAP})"
case "${DB_BOOTSTRAP}" in
    new-container)
        if ! docker inspect "${DB_CONTAINER}" >/dev/null 2>&1; then
            docker run -d --name "${DB_CONTAINER}" --restart unless-stopped \
                -e MYSQL_ROOT_PASSWORD="${DB_ROOT_PASS}" \
                -e MYSQL_DATABASE="${DB_NAME}" \
                -e MYSQL_USER="${DB_USER}" \
                -e MYSQL_PASSWORD="${DB_PASS}" \
                -v "${DB_CONTAINER}-data:/var/lib/mysql" \
                -p "127.0.0.1:${DB_PORT}:3306" \
                mysql:8.0 \
                --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
        fi
        ROOT_PASS="$(docker inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${DB_CONTAINER}" | sed -n 's/^MYSQL_ROOT_PASSWORD=//p' | head -1)"
        for attempt in $(seq 1 60); do
            if docker exec -e MYSQL_PWD="${ROOT_PASS}" "${DB_CONTAINER}" \
                mysql -u root -e 'SELECT 1;' >/dev/null 2>&1; then
                break
            fi
            sleep 2
        done
        docker exec -e MYSQL_PWD="${ROOT_PASS}" "${DB_CONTAINER}" \
            mysql -u root -e "SHOW DATABASES LIKE '${DB_NAME}';" | grep -q "${DB_NAME}"
        ;;
    container)
        ROOT_PASS="$(docker inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${DB_CONTAINER}" | sed -n 's/^MYSQL_ROOT_PASSWORD=//p' | head -1)"
        if [[ -z "${ROOT_PASS}" ]]; then
            echo "MYSQL_ROOT_PASSWORD tidak ditemukan pada container ${DB_CONTAINER}." >&2
            exit 1
        fi
        DB_PASS_SQL="${DB_PASS//\\/\\\\}"
        DB_PASS_SQL="${DB_PASS_SQL//\'/\\\'}"
        docker exec -e MYSQL_PWD="${ROOT_PASS}" -i "${DB_CONTAINER}" mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'%' IDENTIFIED BY '${DB_PASS_SQL}';
ALTER USER '${DB_USER}'@'%' IDENTIFIED BY '${DB_PASS_SQL}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'%';
FLUSH PRIVILEGES;
SQL
        ;;
    external)
        echo "DB sudah disiapkan eksternal; lewati pembuatan."
        ;;
    *)
        echo "DB_BOOTSTRAP tidak dikenal: ${DB_BOOTSTRAP}" >&2
        exit 1
        ;;
esac

echo "==> 5/9 File .env production"
export APP_DIR DOMAIN DB_NAME DB_USER DB_PASS DB_PORT
if [[ ! -f "${APP_DIR}/.env" ]]; then
    python3 - <<'PY'
import os
from pathlib import Path

root = Path(os.environ["APP_DIR"])
text = (root / "deploy" / ".env.production.example").read_text(encoding="utf-8")
for key in ("DOMAIN", "DB_NAME", "DB_USER", "DB_PASS"):
    text = text.replace(f"__{key}__", os.environ[key])
text = text.replace("DB_PORT=3306", f"DB_PORT={os.environ['DB_PORT']}")
(root / ".env").write_text(text, encoding="utf-8")
PY
fi
chown root:"${WWW_USER}" "${APP_DIR}/.env"
chmod 640 "${APP_DIR}/.env"

echo "==> 6/9 Composer + aset frontend"
cd "${APP_DIR}"
"${PHP_BIN}" "$(command -v composer)" install --no-dev --prefer-dist --optimize-autoloader --no-interaction
if ! grep -q '^APP_KEY=base64:' .env; then
    "${PHP_BIN}" artisan key:generate --force --no-interaction
fi
if command -v node >/dev/null 2>&1 && command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
fi
if [[ ! -f public/build/manifest.json ]]; then
    echo "public/build/manifest.json tidak ada; jalankan npm run build." >&2
    exit 1
fi

echo "==> 7/9 Migrasi + seed data awal"
"${PHP_BIN}" artisan migrate --seed --force --no-interaction

echo "==> 8/9 Izin, cache, dan Nginx"
chown -R "${WWW_USER}:${WWW_USER}" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
"${PHP_BIN}" artisan optimize --no-interaction
sed \
    -e "s|__DOMAIN__|${DOMAIN}|g" \
    -e "s|__APP_DIR__|${APP_DIR}|g" \
    -e "s|__PHP_FPM_SOCKET__|/run/php/php${PHP_VERSION}-fpm.sock|g" \
    "${APP_DIR}/deploy/nginx.conf" > "/etc/nginx/sites-available/${DOMAIN}"
ln -sfn "/etc/nginx/sites-available/${DOMAIN}" "/etc/nginx/sites-enabled/${DOMAIN}"
nginx -t
systemctl reload nginx

echo "==> 9/9 HTTPS"
if [[ "${SKIP_CERTBOT}" == "1" ]]; then
    echo "SKIP_CERTBOT=1: lewati Certbot. Pasang sertifikat/Cloudflare SSL secara manual."
else
    certbot --nginx \
        -d "${DOMAIN}" \
        --non-interactive --agree-tos --register-unsafely-without-email --redirect
    systemctl reload nginx
fi

echo "==> Simpan konfigurasi deploy untuk update berikutnya"
cat > /etc/sanmedica-deploy.conf <<EOF
APP_DIR=${APP_DIR}
PHP_VERSION=${PHP_VERSION}
PHP_BIN=${PHP_BIN}
EOF

echo
echo "Selesai: https://${DOMAIN}/"
echo "Log: ${APP_DIR}/storage/logs/laravel.log"
echo "Update berikutnya: sudo bash ${APP_DIR}/deploy/deploy.sh"
