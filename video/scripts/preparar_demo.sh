#!/usr/bin/env bash
# Prepara una copia AISLADA del sitio para grabar el tutorial, con datos 100 % ficticios.
# No toca la base de datos ni los archivos del sitio real.
#   - Copia el sitio en video/.demo/sitio
#   - Crea la base de datos db_video_demo (la borra si ya existía) con datos de ejemplo
#   - Arranca el servidor de la demo en http://127.0.0.1:8001
set -euo pipefail
VIDEO="$(cd "$(dirname "$0")/.." && pwd)"
RAIZ="$(dirname "$VIDEO")"
DEMO="$VIDEO/.demo/sitio"
BD=db_video_demo
PUERTO=8001
MYSQL=(mysql -ujaaz -pjaaz_dev)

if ! pgrep -x mariadbd >/dev/null && ! pgrep -x mysqld >/dev/null; then
    sudo service mariadb start
fi

echo "Copiando el sitio..."
rm -rf "$DEMO" && mkdir -p "$DEMO"
rsync -a --exclude .git --exclude video --exclude 'storage/uploads/*/*' --exclude 'storage/backups/*' \
      --exclude storage/.datos_ejemplo.json --exclude config/config.local.php "$RAIZ/" "$DEMO/"
cat > "$DEMO/config/config.local.php" <<EOF
<?php
return [
    'db'  => ['host' => '127.0.0.1', 'nombre' => '$BD', 'usuario' => 'jaaz', 'clave' => 'jaaz_dev'],
    'app' => ['debug' => false],
];
EOF

echo "Creando la base de datos $BD..."
sudo mysql -e "DROP DATABASE IF EXISTS $BD; CREATE DATABASE $BD CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON $BD.* TO 'jaaz'@'localhost';"
"${MYSQL[@]}" "$BD" < "$RAIZ/database/schema.sql"
"${MYSQL[@]}" "$BD" < "$RAIZ/database/seed.sql"

cd "$DEMO"
/usr/bin/php database/datos_ejemplo.php --si --familias=48 >/dev/null
# Administrador y consultores ficticios (clave de todos: Ejemplo-2026)
/usr/bin/php -r '
define("ROOT", getcwd()); require "core/bootstrap.php";
$pdo = Database::getInstance()->conexion();
$st = $pdo->prepare("INSERT INTO usuarios (nombre,cedula,correo,contrasena,preguntaSeguridad,respuestaSeguridad,rol) VALUES (?,?,?,?,?,?,?)");
$clave = password_hash("Ejemplo-2026", PASSWORD_DEFAULT);
$preg = AuthService::PREGUNTAS[0];
$resp = password_hash("luna", PASSWORD_DEFAULT);
$st->execute(["Carmen Salazar", "V-10000003", "admin@ejemplo.test", $clave, $preg, $resp, "Administrador"]);
foreach ([["Yusmary Rondón", "V-10000004", "yusmary@ejemplo.test"], ["José Gregorio Lara", "V-10000005", "jose@ejemplo.test"],
          ["Ana Belén Marín", "V-10000006", "ana@ejemplo.test"]] as $u) {
    $st->execute([$u[0], $u[1], $u[2], $clave, $preg, $resp, "Consultor"]);
}
// La pregunta del consultor de ejemplo también se responde con "luna" (para la escena de recuperar la clave).
$pdo->prepare("UPDATE usuarios SET preguntaSeguridad = ?, respuestaSeguridad = ? WHERE correo = ?")
    ->execute([$preg, $resp, "consultor@ejemplo.test"]);
'

pkill -f "[p]hp -S 127.0.0.1:$PUERTO" 2>/dev/null || true
nohup /usr/bin/php -S "127.0.0.1:$PUERTO" > "$VIDEO/.demo/servidor.log" 2>&1 &
sleep 1
echo "Demo lista en http://127.0.0.1:$PUERTO"
