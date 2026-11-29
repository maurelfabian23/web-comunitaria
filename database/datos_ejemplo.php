<?php
/**
 * Datos de EJEMPLO para probar el sistema (solo desarrollo). Todo es ficticio.
 *
 *   php database/datos_ejemplo.php              → carga los datos (pide confirmación)
 *   php database/datos_ejemplo.php --si         → carga sin preguntar
 *   php database/datos_ejemplo.php --familias=60 → cantidad de familias (por defecto 25, máx. 300)
 *   php database/datos_ejemplo.php --quitar     → borra SOLO lo que este script cargó
 *
 * Qué crea: 2 usuarios (un vocero y un consultor), familias con sus personas, noticias y comunicados,
 * infraestructura, organizaciones y emprendimientos. No crea documentos ni fotos (requieren archivos reales):
 * súbelos desde el sitio con la cuenta del vocero.
 *
 * Qué se carga se anota en storage/.datos_ejemplo.json; "--quitar" borra exactamente esas filas y nada más,
 * así que tus datos reales nunca se tocan. NO lo uses en el servidor de producción.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo disponible por línea de comandos.');
}

// En Codespaces, "php" es el 8.4 sin pdo_mysql: se reejecuta con el PHP del sistema, que sí lo trae.
if (!extension_loaded('pdo_mysql') && PHP_BINARY !== '/usr/bin/php' && is_executable('/usr/bin/php')) {
    $cmd = '/usr/bin/php -d xdebug.mode=off ' . escapeshellarg(__FILE__);
    foreach (array_slice($argv, 1) as $a) {
        $cmd .= ' ' . escapeshellarg($a);
    }
    passthru($cmd, $codigo);
    exit($codigo);
}

define('ROOT', dirname(__DIR__));
require ROOT . '/core/bootstrap.php';

const CLAVE_EJEMPLO = 'Ejemplo-2026';
const REGISTRO = ROOT . '/storage/.datos_ejemplo.json';

$args = array_slice($argv, 1);
$pdo = Database::getInstance()->conexion();

// ---- Quitar ------------------------------------------------------------------------------------

if (in_array('--quitar', $args, true)) {
    if (!is_file(REGISTRO)) {
        exit("No hay datos de ejemplo cargados (no existe storage/.datos_ejemplo.json).\n");
    }
    $registro = json_decode((string)file_get_contents(REGISTRO), true) ?: [];
    $tablas = [  // orden: primero lo que depende de otras tablas
        'censo_persona' => 'idPersona', 'censo' => 'idCenso', 'noticia' => 'idNoticia',
        'infraestructura' => 'idInfraestructura', 'organizacion' => 'idOrganizacion',
        'emprendimiento' => 'idEmprendimiento', 'usuarios' => 'idUsuario',
    ];
    $pdo->beginTransaction();
    try {
        foreach ($tablas as $tabla => $pk) {
            $ids = array_map('intval', $registro[$tabla] ?? []);
            if ($ids) {
                $n = $pdo->exec("DELETE FROM `$tabla` WHERE `$pk` IN (" . implode(',', $ids) . ')');
                echo "  $tabla: $n fila(s) borradas\n";
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
        exit(1);
    }
    unlink(REGISTRO);
    exit("Listo: los datos de ejemplo fueron eliminados.\n");
}

// ---- Cargar ------------------------------------------------------------------------------------

if (is_file(REGISTRO)) {
    exit("Ya hay datos de ejemplo cargados. Para repetir: php database/datos_ejemplo.php --quitar\n");
}
$cantidad = 25;
foreach ($args as $a) {
    if (preg_match('/^--familias=(\d+)$/', $a, $m)) {
        $cantidad = max(1, min(300, (int)$m[1]));
    }
}
if (!in_array('--si', $args, true)) {
    $bd = (string)config('db.nombre');
    echo "Se cargarán datos FICTICIOS ($cantidad familias, noticias, etc.) en la base de datos \"$bd\".\n";
    echo 'Escribe SI para continuar: ';
    if (strtoupper(trim((string)fgets(STDIN))) !== 'SI') {
        exit("Cancelado.\n");
    }
}

mt_srand(2026);   // mismos datos cada vez
$registro = [];
$insertar = static function (string $tabla, array $fila) use ($pdo, &$registro): int {
    $cols = array_keys($fila);
    $st = $pdo->prepare("INSERT INTO `$tabla` (`" . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')');
    $st->execute($fila);
    $id = (int)$pdo->lastInsertId();
    $registro[$tabla][] = $id;
    return $id;
};
$elegir = static fn(array $lista) => $lista[mt_rand(0, count($lista) - 1)];
$fecha = static fn(int $dias) => date('Y-m-d H:i:s', strtotime("-$dias days 09:00"));

$hombres = ['José', 'Luis', 'Carlos', 'Miguel', 'Pedro', 'Jesús', 'Juan', 'Ángel', 'Víctor', 'Rafael', 'Andrés', 'Eduardo'];
$mujeres = ['María', 'Ana', 'Yolanda', 'Carmen', 'Luisa', 'Rosa', 'Daniela', 'Gabriela', 'Yuleidys', 'Mariana', 'Elena', 'Karina'];
$apellidos = ['Rodríguez', 'Pérez', 'González', 'Hernández', 'Martínez', 'Gómez', 'Ramírez', 'Salazar', 'Marcano', 'Rojas',
    'Mata', 'Velásquez', 'Bastardo', 'Figueroa', 'Subero', 'Millán', 'Guzmán', 'Brito', 'Maita', 'Farías'];
$sinCedula = 0;

$pdo->beginTransaction();
try {
    // Usuarios de prueba
    $respuesta = password_hash(AuthService::normalizarRespuesta('pizza'), PASSWORD_DEFAULT);
    $pregunta = AuthService::PREGUNTAS[2];
    $clave = password_hash(CLAVE_EJEMPLO, PASSWORD_DEFAULT);
    $vocero = $insertar('usuarios', ['nombre' => 'Marisol Figueroa', 'cedula' => 'V-10000001', 'correo' => 'vocero@ejemplo.test',
        'contrasena' => $clave, 'preguntaSeguridad' => $pregunta, 'respuestaSeguridad' => $respuesta, 'rol' => 'VoceroComunal', 'activo' => 1]);
    $insertar('usuarios', ['nombre' => 'Pedro Marcano', 'cedula' => 'V-10000002', 'correo' => 'consultor@ejemplo.test',
        'contrasena' => $clave, 'preguntaSeguridad' => $pregunta, 'respuestaSeguridad' => $respuesta, 'rol' => 'Consultor', 'activo' => 1]);

    // Censo: familias y personas
    $usadas = [];
    $personas = 0;
    $cedulaN = 20000000;
    for ($i = 0; $i < $cantidad; $i++) {
        do {
            if (mt_rand(1, 100) <= 80) {
                $tipo = 'Edificio';
                $edificio = (string)mt_rand(1, 32);
                $apto = mt_rand(1, 5) . '-' . $elegir(['A', 'B', 'C', 'D']);
            } else {
                $tipo = 'Tetra';
                $edificio = (string)mt_rand(1, 130);
                $apto = $elegir(['Planta baja', 'Planta alta']);
            }
        } while (isset($usadas["$tipo|$edificio|$apto"]));
        $usadas["$tipo|$edificio|$apto"] = true;

        $ap1 = $elegir($apellidos);
        $ap2 = $elegir($apellidos);
        $miembros = mt_rand(1, 6);
        $idCenso = $insertar('censo', [
            'nombreFamilia' => "Familia $ap1 $ap2", 'tipoVivienda' => $tipo, 'edificio' => $edificio, 'apartamento' => $apto,
            'cantidadMiembros' => $miembros,
            'telefonoContacto' => mt_rand(1, 10) <= 8 ? '0' . $elegir(['412', '414', '416', '424', '426']) . '-' . mt_rand(1000000, 9999999) : null,
            'direccion' => null,
            'situacionDocumental' => $elegir(['ConDocumento', 'ConDocumento', 'EnProceso', 'EnProceso', 'SinInformacion']),
            'observaciones' => mt_rand(1, 8) === 1 ? 'Dato de ejemplo: visita de actualización pendiente.' : null,
            'creadoPor' => $vocero,
        ]);

        for ($p = 0; $p < $miembros; $p++) {
            $mujer = mt_rand(0, 1) === 1;
            if ($p === 0) {
                $edad = mt_rand(24, 78);
                $parentesco = 'Jefe(a) de familia';
            } elseif ($p === 1 && $miembros > 2) {
                $edad = mt_rand(24, 75);
                $parentesco = 'Cónyuge';
            } else {
                $edad = $elegir([2, 5, 8, 11, 14, 17, 20, 23, 28, 33, 60, 72]);
                $parentesco = $edad >= 55 ? 'Padre o madre' : 'Hijo(a)';
            }
            $nac = date('Y-m-d', strtotime("-$edad years -" . mt_rand(0, 360) . ' days'));
            $insertar('censo_persona', [
                'idCenso' => $idCenso,
                'nombre' => ($mujer ? $elegir($mujeres) : $elegir($hombres)) . " $ap1",
                'cedula' => $edad >= 18 ? 'V-' . (++$cedulaN) : null,
                'fechaNacimiento' => $nac,
                'sexo' => $mujer ? 'Femenino' : 'Masculino',
                'parentesco' => $parentesco,
                'condicionEspecial' => mt_rand(1, 12) === 1 ? $elegir(['Discapacidad', 'EnfermedadCronica', 'Otra']) : 'Ninguna',
            ]);
            $personas++;
        }
    }

    // Noticias y comunicados
    $noticias = [
        ['Noticia', 'Jornada de limpieza en las áreas comunes', "Este sábado a las 8:00 a. m. se realizará una jornada de limpieza en los pasillos y áreas verdes.\n\nTraiga guantes y bolsas. Habrá refrigerio para los participantes.", 2],
        ['Comunicado', 'Cronograma de distribución de gas', "El Consejo Comunal informa el cronograma de distribución de gas doméstico para la próxima semana.\n\nConsulte con su vocero de edificio el día que le corresponde.", 5],
        ['Noticia', 'Operativo de salud en la posta', "La posta de salud atenderá consultas de medicina general y vacunación infantil el jueves, desde las 9:00 a. m.", 9],
        ['Comunicado', 'Corte programado de agua', "Por trabajos de mantenimiento habrá interrupción del servicio de agua el martes entre las 10:00 a. m. y las 4:00 p. m.\n\nSe recomienda almacenar agua con anticipación.", 14],
        ['Noticia', 'Inscripciones abiertas en la escuela', "Ya están abiertas las inscripciones para el próximo año escolar. Lleve cédula del representante y partida de nacimiento del estudiante.", 21],
        ['Noticia', 'Torneo deportivo comunitario', "Se invita a los jóvenes de la urbanización a inscribirse en el torneo de fútbol sala. Las inscripciones son gratuitas.", 30],
    ];
    foreach ($noticias as [$tipo, $titulo, $contenido, $dias]) {
        $insertar('noticia', ['titulo' => $titulo, 'contenido' => $contenido, 'tipo' => $tipo, 'creadoPor' => $vocero, 'fechaPublicacion' => $fecha($dias)]);
    }

    // Infraestructura
    foreach ([
        ['Cancha deportiva', 'Servicio', 'Frente a los edificios 10 al 14', 'Bueno', 'Cancha de usos múltiples para fútbol sala y baloncesto.'],
        ['Parque infantil', 'AreaVerde', 'Entre los edificios 20 y 21', 'Deteriorado', 'Requiere reparación de columpios y pintura.'],
        ['Casa comunal', 'Servicio', 'Entrada principal de la urbanización', 'Excelente', 'Sede del Consejo Comunal y salón de reuniones.'],
        ['Tanque de agua principal', 'Servicio', 'Parte alta de la urbanización', 'En Mantenimiento', 'En revisión por la hidrológica.'],
        ['Área verde del lago', 'AreaVerde', 'Costado este, cerca del lago', 'Bueno', 'Espacio de recreación y paseo.'],
        ['Edificio 12', 'Edificio', 'Calle 3', 'Bueno', 'Edificio de 20 apartamentos.'],
    ] as [$nombre, $tipo, $ubic, $estado, $desc]) {
        $insertar('infraestructura', ['nombre' => $nombre, 'tipo' => $tipo, 'ubicacion' => $ubic, 'estado' => $estado, 'descripcion' => $desc]);
    }

    // Organizaciones
    foreach ([
        ['Comité de Salud', 'Salud', 'Yolanda Mata', '0414-5550101', 'Coordina operativos de salud y jornadas de vacunación.'],
        ['Comité de Deportes', 'Deportiva', 'Rafael Brito', '0424-5550102', 'Organiza torneos y actividades deportivas.'],
        ['Comité de Cultura', 'Cultural', 'Elena Salazar', '0412-5550103', 'Promueve actividades culturales y tradiciones locales.'],
        ['Comité de Educación', 'Educativa', 'Andrés Rojas', '0416-5550104', 'Apoya a la escuela y a los estudiantes de la comunidad.'],
    ] as [$nombre, $tipo, $resp, $tel, $desc]) {
        $insertar('organizacion', ['nombre' => $nombre, 'tipo' => $tipo, 'responsable' => $resp, 'contacto' => $tel, 'descripcion' => $desc]);
    }

    // Emprendimientos
    foreach ([
        ['Bodega Don Pedro', 'Pedro Velásquez', 'Bodega', '0414-5550201', 'Edificio 5, planta baja', 'Víveres, bebidas y productos de primera necesidad.'],
        ['Panadería La Espiga', 'Carmen Guzmán', 'Panadería', '0424-5550202', 'Edificio 18, planta baja', 'Pan fresco todos los días a partir de las 6:00 a. m.'],
        ['Peluquería Estilo Mariana', 'Mariana Farías', 'Peluquería', '0412-5550203', 'Edificio 9, apartamento 1-A', 'Cortes, tintes y peinados. Se atiende con cita.'],
        ['Reparaciones Luis', 'Luis Maita', 'Reparación de celulares', '0416-5550204', 'Tetra 44', 'Reparación de teléfonos y venta de accesorios.'],
        ['Dulces Doña Rosa', 'Rosa Subero', 'Repostería', '0426-5550205', 'Edificio 22, apartamento 2-C', 'Tortas y dulces por encargo.'],
        ['Ferretería El Tornillo', 'Víctor Millán', 'Ferretería', '0414-5550206', 'Entrada principal', 'Materiales de construcción y herramientas.'],
    ] as [$nombre, $prop, $rubro, $tel, $ubic, $desc]) {
        $insertar('emprendimiento', ['nombreNegocio' => $nombre, 'propietario' => $prop, 'rubro' => $rubro, 'contacto' => $tel, 'ubicacion' => $ubic, 'descripcion' => $desc]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'ERROR: no se cargó nada. ' . $e->getMessage() . "\n");
    exit(1);
}

file_put_contents(REGISTRO, json_encode($registro, JSON_PRETTY_PRINT));
echo "Datos de ejemplo cargados:\n";
echo "  $cantidad familias, $personas personas, " . count($noticias) . ' noticias/comunicados, 6 obras, 4 organizaciones, 6 emprendimientos' . "\n\n";
echo "Cuentas de prueba (clave para ambas: " . CLAVE_EJEMPLO . "):\n";
echo "  Vocero comunal:  vocero@ejemplo.test    (o cédula V-10000001)\n";
echo "  Consultor:       consultor@ejemplo.test (o cédula V-10000002)\n\n";
echo "Para borrarlo todo:  php database/datos_ejemplo.php --quitar\n";
