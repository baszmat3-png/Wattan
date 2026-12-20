#!/bin/sh
set -e
APP=/var/www/html
PORT="${PORT:-80}"
# ensure exactly one MPM (prefork) is enabled
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || ln -s ../mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Persistent storage: Railway volume mounted at /data holds the SQLite DB and uploads
if [ -d /data ]; then
  for d in data uploads; do
    mkdir -p "/data/$d"
    [ -f "$APP/$d/.htaccess" ] && [ ! -f "/data/$d/.htaccess" ] && cp "$APP/$d/.htaccess" "/data/$d/.htaccess"
    rm -rf "$APP/$d"
    ln -s "/data/$d" "$APP/$d"
  done
  chown -R www-data:www-data /data
fi
exec docker-php-entrypoint "$@"
