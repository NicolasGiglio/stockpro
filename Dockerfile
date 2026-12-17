# StockPro en un solo contenedor: Apache + PHP 8.3 + MariaDB.
# Pensado para una demo pública: la base se recrea con datos de ejemplo en cada arranque.
FROM php:8.3-apache

ENV TZ=America/Argentina/Buenos_Aires \
    STOCKPRO_DB_HOST=127.0.0.1 \
    STOCKPRO_DB_NAME=stockpro \
    STOCKPRO_DB_USER=stockpro \
    STOCKPRO_DB_PASS=stockpro_demo

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server tzdata \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/mariadb.cnf /etc/mysql/mariadb.conf.d/99-stockpro.cnf
COPY docker/start.sh /usr/local/bin/start-stockpro
COPY database/schema.sql /docker-init/schema.sql
COPY . /var/www/html/

# Fuera del directorio público: scripts de Docker, SQL y documentación
RUN chmod +x /usr/local/bin/start-stockpro \
    && rm -rf /var/www/html/docker /var/www/html/database /var/www/html/Dockerfile \
              /var/www/html/render.yaml /var/www/html/.github /var/www/html/*.md \
    && chown -R www-data:www-data /var/www/html

CMD ["start-stockpro"]
