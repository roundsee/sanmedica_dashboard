#!/usr/bin/env bash
# Update kode setelah deploy pertama (TANPA seed, agar data Excel tidak tertimpa).
#
# Cara pakai:
#   sudo ./deploy/deploy.sh
#
# Jika APP_DIR adalah repo git, skrip menjalankan `git pull --ff-only` dulu
# (matikan dengan GIT_PULL=0). Variabel opsional: APP_DIR, PHP_VERSION, PHP_BIN,
# GIT_PULL, DEPLOY_CONFIG. Berkas /etc/sanmedica-deploy.conf (ditulis saat
# instalasi) dibaca otomatis bila ada.

set -euo pipefail

DEPLOY_CONFIG="${DEPLOY_CONFIG:-/etc/sanmedica-deploy.conf}"
if [[ -f "${DEPLOY_CONFIG}" ]]; then
    # shellcheck disable=SC1090
    source "${DEPLOY_CONFIG}"
fi

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
PHP_VERSION="${PHP_VERSION:-$("${PHP_BIN}" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')}"
WWW_USER="www-data"

if [[ "${EUID}" -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo ./deploy/deploy.sh" >&2
    exit 1
fi

if [[ ! -f "${APP_DIR}/artisan" ]]; then
    echo "Direktori proyek tidak ditemukan: ${APP_DIR}" >&2
    exit 1
fi

export COMPOSER_ALLOW_SUPERUSER=1
cd "${APP_DIR}"

if [[ "${GIT_PULL:-1}" == "1" && -d .git ]]; then
    echo "==> Git pull --ff-only"
    git pull --ff-only
fi

echo "==> Composer dependencies"
"${PHP_BIN}" "$(command -v composer)" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "==> Aset frontend"
if command -v node >/dev/null 2>&1 && command -v npm >/dev/null 2>&1; then
    NODE_OK="$(node -e 'const [a,b]=process.versions.node.split(".").map(Number); process.stdout.write((a>22 || (a===22 && b>=12) || (a===20 && b>=19)) ? "1" : "0")')"
    if [[ "${NODE_OK}" == "1" ]]; then
        npm ci --no-audit --no-fund
        npm run build
    else
        echo "Versi Node terlalu lama untuk Vite 8; memakai public/build yang diunggah."
    fi
else
    echo "Node/npm tidak tersedia; memakai public/build yang diunggah."
fi

if [[ ! -f public/build/manifest.json ]]; then
    echo "public/build/manifest.json tidak ada. Jalankan 'npm ci && npm run build' di mesin lokal" >&2
    echo "lalu unggah folder public/build, atau pasang Node 22 di VPS." >&2
    exit 1
fi

echo "==> Migrasi (tanpa seed)"
"${PHP_BIN}" artisan migrate --force --no-interaction

echo "==> Cache & izin"
"${PHP_BIN}" artisan optimize:clear --no-interaction
"${PHP_BIN}" artisan optimize --no-interaction
chown -R "${WWW_USER}:${WWW_USER}" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

echo "==> Reload layanan"
systemctl reload "php${PHP_VERSION}-fpm"
systemctl reload nginx

echo "Selesai."
