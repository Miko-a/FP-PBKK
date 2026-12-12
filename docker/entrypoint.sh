#!/bin/sh
set -e

cd /var/www/html

# APP_KEY wajib ada. Kalau kosong, buat key sementara agar container tetap jalan
# (sesi login akan hilang setiap restart, jadi sebaiknya isi APP_KEY di .env).
if [ -z "$APP_KEY" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
    echo "[entrypoint] PERINGATAN: APP_KEY kosong, memakai key sementara. Isi APP_KEY di .env."
fi

# Langkah setup hanya dijalankan oleh service web (bukan scheduler).
if [ "$1" = "apache2-foreground" ]; then
    if [ "$DB_CONNECTION" = "mysql" ] || [ "$DB_CONNECTION" = "mariadb" ]; then
        echo "[entrypoint] Menunggu database ${DB_HOST}:${DB_PORT:-3306} ..."
        i=0
        until php -r '
            try {
                new PDO(
                    "mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306),
                    getenv("DB_USERNAME"),
                    getenv("DB_PASSWORD")
                );
            } catch (Throwable $e) { exit(1); }
        ' 2>/dev/null; do
            i=$((i + 1))
            if [ "$i" -ge 60 ]; then
                echo "[entrypoint] Database tidak bisa dihubungi setelah 60 detik." >&2
                exit 1
            fi
            sleep 1
        done
    elif [ "$DB_CONNECTION" = "sqlite" ]; then
        DB_FILE="${DB_DATABASE:-database/database.sqlite}"
        [ -f "$DB_FILE" ] || { touch "$DB_FILE"; chown www-data:www-data "$DB_FILE"; }
    fi

    # Migrate + seed data demo sekali saja jika AUTO_SEED=true (lihat routes/console.php)
    php artisan app:setup-database

    php artisan optimize:clear
    php artisan optimize

    # File yang dibuat oleh root di atas harus bisa ditulis Apache (www-data).
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
