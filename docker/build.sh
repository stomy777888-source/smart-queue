#!/bin/bash
# Runs once, while the image is made. Everything slow happens here, so the demo starts quickly.
set -e

cp docker/demo.env .env
composer dump-autoload --no-dev --optimize
php artisan key:generate --force
php artisan optimize # settings, routes and pages, ready to use

# The database, with its made-up visits
mariadb-install-db --defaults-file=docker/mariadb.cnf --auth-root-authentication-method=normal --skip-test-db > /dev/null
chown -R www-data /data
mariadbd --defaults-file=docker/mariadb.cnf --user=www-data &
until [ -S /tmp/mysql.sock ]; do sleep 0.1; done
php artisan migrate --seed --force
kill %1 && wait

chown -R www-data storage bootstrap/cache
