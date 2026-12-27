#!/bin/bash
# Runs when the container starts: the database, the live updates, PHP and nginx.
mariadbd --defaults-file=docker/mariadb.cnf &
until [ -S /tmp/mysql.sock ]; do sleep 0.1; done

# Adds the days since the image was made, and starts today's morning now
php artisan db:seed --force

php artisan reverb:start &
php-fpm8.3 --fpm-config docker/php-fpm.conf &
nginx -c /app/docker/nginx.conf -g 'daemon off;' &

wait -n # if one of them stops, the container stops too, and the host starts a new one
