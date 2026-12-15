#!/bin/sh
# Démarrage sur Render : port imposé, migrations, caches, puis Apache
set -e

# Render fournit le port dans $PORT (10000 par défaut)
PORT="${PORT:-10000}"
sed -i "s/Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force
php artisan config:cache
php artisan route:cache

exec apache2-foreground
