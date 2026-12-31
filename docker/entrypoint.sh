#!/bin/sh
set -e

cd /var/www/html

echo "[LMC] Initializing Laptop Management Center container..."

# 1. Ensure Vite dev marker and any stale dev package cache do not exist in production
rm -f /var/www/html/public/hot /var/www/html/bootstrap/cache/*.php

# 2. Ensure required writable directories exist (including mounted host volumes)
mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private/wallpapers/optimized \
    /var/www/html/storage/app/private/scripts \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /run/php

# 3. Create .env from .env.docker if .env was not mounted or present
if [ ! -f /var/www/html/.env ] && [ -f /var/www/html/.env.docker ]; then
    echo "[LMC] Creating .env from .env.docker..."
    cp /var/www/html/.env.docker /var/www/html/.env
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwx /var/www/html/storage /var/www/html/bootstrap/cache

# 4. Generate APP_KEY if empty (and persist into mounted .env)
if [ -z "${APP_KEY}" ]; then
    unset APP_KEY
    FILE_KEY=$(grep -E '^APP_KEY=' /var/www/html/.env 2>/dev/null | cut -d '=' -f2- | tr -d '\r"' || true)
    if [ -z "${FILE_KEY}" ]; then
        echo "[LMC] Generating APP_KEY..."
        php artisan key:generate --force --ansi
    fi
fi

# 5. Wait for Database (PostgreSQL / MariaDB / MySQL) to accept connections
if [ "${DB_CONNECTION:-pgsql}" != "sqlite" ]; then
    echo "[LMC] Waiting for [${DB_CONNECTION:-pgsql}] database at ${DB_HOST:-central-postgres}:${DB_PORT:-5432}..."
    ATTEMPTS=0
    until php -r '
        $conn = getenv("DB_CONNECTION") ?: "pgsql";
        $host = getenv("DB_HOST") ?: "central-postgres";
        $port = getenv("DB_PORT") ?: ($conn === "pgsql" ? "5432" : "3306");
        $db   = getenv("DB_DATABASE") ?: "lmc_db";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") !== false ? getenv("DB_PASSWORD") : "!123qwe";
        $dsn  = $conn === "pgsql"
            ? "pgsql:host={$host};port={$port};dbname={$db}"
            : "mysql:host={$host};port={$port};dbname={$db}";
        try {
            new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    ' >/dev/null 2>&1; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "[LMC] Warning: Database still unreachable after 60s, continuing startup..."
            break
        fi
        sleep 2
    done
    echo "[LMC] Database connection verified."
fi

# 6. Run storage link, migrations, and automatic snapshot data migration (if fresh DB)
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force --ansi

USER_COUNT=$(php -r '
require "/var/www/html/vendor/autoload.php";
$app = require "/var/www/html/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try { echo \App\Models\User::count(); } catch (Throwable $e) { echo "0"; }
')

if [ "${USER_COUNT}" = "0" ]; then
    if [ -f /var/www/html/database/snapshots/lmc_migration_snapshot.json.gz ]; then
        echo "[LMC] Fresh database detected — automatically importing full LMC migration snapshot into PostgreSQL..."
        php artisan lmc:restore-snapshot --force --ansi
    else
        php -r '
        require "/var/www/html/vendor/autoload.php";
        $app = require "/var/www/html/bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        try {
            if (\App\Models\User::count() === 0) {
                \App\Models\User::create([
                    "name" => "Super Administrator",
                    "email" => "superadmin@lmc.local",
                    "password" => \Illuminate\Support\Facades\Hash::make("password"),
                    "role" => "super_admin",
                    "is_active" => true,
                ]);
                echo "[LMC] Default admin created (superadmin@lmc.local).\n";
            }
        } catch (Throwable $e) {}
        '
    fi
fi

# 7. Optimize Laravel caches for production speed
php artisan optimize:clear >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 8. Re-apply www-data ownership after artisan CLI commands
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "[LMC] Starting Nginx, PHP-FPM, VIP Deploy Worker, and 2 Parallel Scan Workers..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
