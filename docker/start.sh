#!/bin/sh
# Arranque del contenedor: MariaDB en segundo plano, carga de datos demo y Apache en primer plano.
set -e

# Render (y otros hostings) indican el puerto en la variable PORT
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# MariaDB
mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
if [ ! -d /var/lib/mysql/mysql ]; then
    mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null
fi
mariadbd-safe --user=mysql > /dev/null 2>&1 &

echo "Esperando a MariaDB..."
for i in $(seq 1 30); do
    mariadb-admin ping --silent 2>/dev/null && break
    sleep 1
done

# Esquema + datos demo y un usuario propio para la app (root solo entra por socket local)
mariadb -u root < /docker-init/schema.sql
mariadb -u root <<SQL
CREATE USER IF NOT EXISTS '${STOCKPRO_DB_USER}'@'127.0.0.1' IDENTIFIED BY '${STOCKPRO_DB_PASS}';
CREATE USER IF NOT EXISTS '${STOCKPRO_DB_USER}'@'localhost' IDENTIFIED BY '${STOCKPRO_DB_PASS}';
GRANT ALL PRIVILEGES ON ${STOCKPRO_DB_NAME}.* TO '${STOCKPRO_DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON ${STOCKPRO_DB_NAME}.* TO '${STOCKPRO_DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
echo "Base de datos lista. Iniciando Apache en el puerto ${PORT}..."

exec apache2-foreground
