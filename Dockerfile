# The online demo: the site, the live updates and the database in one container.
# A real hospital would keep its database on another server, with backups.
FROM ubuntu:24.04

RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        ca-certificates composer unzip tzdata nginx-light \
        mariadb-server-core mariadb-client-core \
        php8.3-cli php8.3-fpm php8.3-curl php8.3-mbstring php8.3-mysql php8.3-xml \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# The packages come first, because Docker keeps this step until composer.lock changes
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-progress

COPY . .
RUN bash docker/build.sh

USER www-data
EXPOSE 10000
CMD ["bash", "docker/start.sh"]
