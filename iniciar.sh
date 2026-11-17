#!/usr/bin/env bash
# Inicia el sistema en desarrollo: MariaDB + servidor PHP.
# Uso:  ./iniciar.sh [puerto]      (por defecto 8000)
cd "$(dirname "$0")" || exit 1
PUERTO="${1:-8000}"

# PHP del sistema (8.3): trae pdo_mysql, gd y zip. El PHP 8.4 de Codespaces no.
PHP=/usr/bin/php
if ! "$PHP" -m | grep -q pdo_mysql; then
    echo "ERROR: $PHP no tiene pdo_mysql. Instale: sudo apt-get install -y php-mysql php-gd php-zip php-mbstring"
    exit 1
fi

# MariaDB
if ! pgrep -x mariadbd >/dev/null && ! pgrep -x mysqld >/dev/null; then
    echo "Iniciando MariaDB..."
    sudo service mariadb start || exit 1
fi

echo "Sistema en http://localhost:$PUERTO  (Ctrl+C para detener)"
exec "$PHP" -S "0.0.0.0:$PUERTO"
