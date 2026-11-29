#!/usr/bin/env bash
# Prepara un Codespace nuevo: PHP, MariaDB, base de datos y datos de ejemplo.
# Se ejecuta solo al crear (o reconstruir) el contenedor. Repetirlo no duplica datos.
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1

echo "==> Instalando PHP y MariaDB (tarda unos minutos)..."
sudo apt-get update -qq
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq \
    mariadb-server php-cli php-mysql php-mbstring php-gd php-zip >/dev/null

# Límites de subida: el servidor de desarrollo de PHP no lee .user.ini.
dir_ini="$(/usr/bin/php -r 'echo PHP_CONFIG_FILE_SCAN_DIR;')"
printf 'upload_max_filesize = 32M\npost_max_size = 36M\n' | sudo tee "$dir_ini/99-comunidad.ini" >/dev/null

echo "==> Configurando la base de datos..."
if [ ! -f config/config.local.php ]; then
    clave_nueva="$(/usr/bin/php -r 'echo bin2hex(random_bytes(16));')"
    cat > config/config.local.php <<PHP
<?php
// Generado por .devcontainer/instalar.sh (no se sube a git).
return [
    'db' => ['host' => '127.0.0.1', 'nombre' => 'db_comunidad_jaaz', 'usuario' => 'jaaz', 'clave' => '$clave_nueva'],
];
PHP
fi

leer_db() { /usr/bin/php -r '$c = require "config/config.php"; echo $c["db"][$argv[1]];' "$1"; }
bd="$(leer_db nombre)"
usuario="$(leer_db usuario)"
clave="$(leer_db clave)"

sudo service mariadb start

sudo mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`$bd\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$usuario'@'localhost' IDENTIFIED BY '$clave';
ALTER USER '$usuario'@'localhost' IDENTIFIED BY '$clave';
GRANT ALL PRIVILEGES ON \`$bd\`.* TO '$usuario'@'localhost';
SQL

sudo mariadb "$bd" < database/schema.sql
contar() { sudo mariadb -N -B "$bd" -e "SELECT COUNT(*) FROM $1"; }

# Los datos solo se cargan en una base vacía; así nunca se pisa lo que ya se registró.
if [ "$(contar usuarios)" -eq 0 ]; then
    echo "==> Cargando la reseña histórica y los datos de ejemplo..."
    if [ "$(contar resena_historica)" -eq 0 ]; then
        sudo mariadb "$bd" < database/seed.sql
    fi
    # Si el contenedor se reconstruyó, el registro anterior apunta a filas que ya no existen.
    rm -f storage/.datos_ejemplo.json
    /usr/bin/php database/datos_ejemplo.php --si
fi

# El instalador se borra al usarlo; si la base está sin administrador, se recupera.
if [ ! -f install.php ] && [ "$(contar "usuarios WHERE rol = 'Administrador'")" -eq 0 ]; then
    git checkout -- install.php
fi

echo
echo "Listo. Ejecute ./iniciar.sh para abrir el sistema."
echo "La primera vez, cree su cuenta de administrador agregando /install.php a la dirección."
