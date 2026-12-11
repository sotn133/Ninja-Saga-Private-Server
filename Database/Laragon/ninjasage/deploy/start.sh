#!/bin/sh
set -eu
# Fail closed until an operator explicitly enables a reviewed deployment.
if [ "${TEST_DEPLOY_APPROVED:-}" != "yes" ]; then
  echo "Deployment blocked: security review and access controls required." >&2
  exit 1
fi
: "${APP_KEY:?Set a unique Laravel APP_KEY}"
: "${APP_URL:?Set the HTTPS service URL}"
if [ -n "${DATABASE_URL:-}" ]; then
  case "$DATABASE_URL" in mysql://*) export DB_URL="$DATABASE_URL";; *) echo "Expected MySQL DATABASE_URL" >&2; exit 1;; esac
else
  : "${DB_HOST:?Set MySQL host}"
  : "${DB_DATABASE:?Set MySQL database}"
  : "${DB_USERNAME:?Set MySQL username}"
  : "${DB_PASSWORD:?Set MySQL password}"
fi
export APP_ENV=production APP_DEBUG=false DB_CONNECTION=mysql LOG_CHANNEL=stderr
port="${PORT:-3000}"
case "$port" in *[!0-9]*|'') exit 1;; esac
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
su -s /bin/sh www-data -c 'php artisan package:discover --ansi'
su -s /bin/sh www-data -c 'php artisan migrate --force'
# Never seed automatically: original seeder resets game data and creates default credentials.
exec apache2-foreground
