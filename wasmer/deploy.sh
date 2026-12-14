#!/usr/bin/env bash
# Deploy PesanYuk ke Wasmer Edge.
#
#   bash wasmer/deploy.sh               -> build lalu `wasmer deploy`
#   bash wasmer/deploy.sh --build-only  -> hanya membuat folder .wasmer-build (untuk dicek)
#
# Folder .wasmer-build berisi salinan bersih aplikasi: tanpa .env (rahasia), tanpa paket dev,
# tanpa file Docker/tes. Hanya folder itu yang di-upload ke Wasmer.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BUILD="$ROOT/.wasmer-build"
BUILD_ONLY=false
[ "${1:-}" = "--build-only" ] && { BUILD_ONLY=true; shift; }

cd "$ROOT"

# `bash` di PowerShell bisa berarti WSL (Linux) yang tidak melihat wasmer/php/composer Windows.
if grep -qi microsoft /proc/version 2>/dev/null; then
    echo "Skrip ini sedang berjalan di WSL, bukan Git Bash. Dari PowerShell jalankan:" >&2
    echo "  & \"C:\\Program Files\\Git\\bin\\bash.exe\" wasmer/deploy.sh" >&2
    exit 1
fi

if [ "$BUILD_ONLY" = false ] && ! command -v wasmer >/dev/null 2>&1; then
    echo "Wasmer CLI belum terpasang. Lihat https://docs.wasmer.io/install lalu jalankan 'wasmer login'." >&2
    exit 1
fi

if grep -q "GANTI_USERNAME_WASMER" wasmer/app.yaml; then
    echo "Isi dulu 'owner' di wasmer/app.yaml dengan username Wasmer kamu." >&2
    [ "$BUILD_ONLY" = true ] || exit 1
fi

echo "==> Menyiapkan $BUILD"
rm -rf "$BUILD"
mkdir -p "$BUILD"

tar \
    --exclude=./.git \
    --exclude=./.wasmer-build \
    --exclude=./.env \
    --exclude='./.env.*' \
    --exclude=./vendor \
    --exclude=./node_modules \
    --exclude=./tests \
    --exclude=./docker \
    --exclude=./Dockerfile \
    --exclude='./docker-compose*.yml' \
    --exclude=./.dockerignore \
    --exclude=./wasmer \
    --exclude=./storage \
    --exclude=./bootstrap/cache \
    --exclude='./database/*.sqlite' \
    --exclude=./public/storage \
    --exclude=./public/hot \
    --exclude=./.claude \
    --exclude=./.idea \
    --exclude=./.vscode \
    --exclude=./CLAUDE.md \
    --exclude=./AGENTS.md \
    --exclude=./phpunit.xml \
    -cf - . | tar -xf - -C "$BUILD"

# Kerangka folder storage & cache yang dibutuhkan Laravel
mkdir -p "$BUILD"/storage/app/public "$BUILD"/storage/app/private \
         "$BUILD"/storage/framework/cache/data "$BUILD"/storage/framework/sessions \
         "$BUILD"/storage/framework/views "$BUILD"/storage/logs "$BUILD"/bootstrap/cache

cp wasmer/wasmer.toml wasmer/app.yaml "$BUILD"/
cp wasmer/router.php "$BUILD"/wasmer-router.php
mkdir -p "$BUILD"/php-config
cp wasmer/php.ini "$BUILD"/php-config/php.ini

echo "==> composer install (tanpa paket dev)"
(cd "$BUILD" && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts)

# Buat bootstrap/cache/packages.php & services.php sekarang, karena folder aplikasi
# di Wasmer bisa read-only. Konfigurasi TIDAK di-cache: nilainya dibaca dari env Wasmer.
echo "==> Menyiapkan cache paket Laravel"
(cd "$BUILD" && php artisan package:discover --ansi)

if [ "$BUILD_ONLY" = true ]; then
    echo "==> Selesai (build saja): $BUILD"
    exit 0
fi

echo "==> wasmer deploy"
(cd "$BUILD" && wasmer deploy "$@")

# CLI Wasmer bisa menambahkan app_id ke app.yaml: simpan kembali ke repo.
cp "$BUILD"/app.yaml wasmer/app.yaml
echo "==> Deploy selesai."
