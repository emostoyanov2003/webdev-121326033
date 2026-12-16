#!/bin/sh
set -eu
case "${PORT:-8080}" in *[!0-9]*|'') echo "Invalid PORT" >&2; exit 1;; esac
if [ -z "${APP_KEY:-}" ]; then
  echo "APP_KEY must be supplied through the hosting environment." >&2; exit 1
fi
# The image has no credentials or a default administrator. Keep storage in the database.
sed -i -E "s/^Listen [0-9]+$/Listen ${PORT:-8080}/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-8080}>/" /etc/apache2/sites-available/000-default.conf
if [ "${RUN_MIGRATIONS:-false}" = true ]; then php artisan migrate --force --no-interaction; fi
php artisan config:clear --no-interaction
php artisan package:discover --no-interaction
chown -R www-data:www-data storage bootstrap/cache
exec "$@"
