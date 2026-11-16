<?php
/**
 * M02 — Censo poblacional.
 *  - Datos nominales (familias y personas): solo Vocero comunal y Administrador.
 *  - Estadísticas agregadas: públicas (no revelan nombres, direcciones ni teléfonos).
 */
class CensoController extends CrudController
{
    protected array $accionesPublicas = ['estadisticas'];

    private const TIPOS_VIVIENDA = ['Edificio' => 'Edificio', 'Tetra' => 'Tetra'];
    private const DOCUMENTACION = [
        'ConDocumento'   => 'Con documento de propiedad',
        'EnProceso'      => 'Documento en proceso',
        'SinInformacion' => 'Sin información',
    ];
    private const GRUPOS = [
        'ninos'   => 'Niños y niñas (0 a 14 años)',
        'jovenes' => 'Jóvenes (15 a 25 años)',
        'adultos' => 'Adultos (26 a 59 años)',
        'mayores' => 'Adultos mayores (60 años o más)',
    ];

    protected function definicion(): array
    {
        return [
            'modelo'         => new CensoModel(),
            'singular'       => 'familia',
            'plural'         => 'Censo poblacional',
            'femenino'       => true,
            'permiso'        => 'censo.gestionar',
            'permisoLectura' => 'censo.gestionar',
            'autor'          => true,
            'campos'         => [
                'nombreFamilia'       => ['etiqueta' => 'Nombre de la familia', 'tipo' => 'text', 'requerido' => true, 'max' => 150,
                                          'ayuda' => 'Ejemplo: Familia Rodríguez Pérez.'],
                'tipoVivienda'        => ['etiqueta' => 'Tipo de vivienda', 'tipo' => 'select', 'requerido' => true, 'opciones' => self::TIPOS_VIVIENDA],
                'edificio'            => ['etiqueta' => 'N.º de edificio o tetra', 'tipo' => 'text', 'requerido' => true, 'max' => 30],
                'apartamento'         => ['etiqueta' => 'Apartamento o módulo', 'tipo' => 'text', 'requerido' => true, 'max' => 30,
                                          'ayuda' => 'Ejemplo: 3-B, o "planta baja" / "planta alta" en las tetras.'],
                'cantidadMiembros'    => ['etiqueta' => 'Cantidad de miembros', 'tipo' => 'number', 'requerido' => true, 'defecto' => 1, 'min' => 1, 'max' => 40],
                'telefonoContacto'    => ['etiqueta' => 'Teléfono de contacto', 'tipo' => 'tel', 'max' => 20],
                'situacionDocumental' => ['etiqueta' => 'Documento de propiedad', 'tipo' => 'select', 'requerido' => true,
                                          'defecto' => 'SinInformacion', 'opciones' => self::DOCUMENTACION],
                'direccion'           => ['etiqueta' => 'Punto de referencia', 'tipo' => 'text', 'max' => 255],
                'observaciones'       => ['etiqueta' => 'Observaciones', 'tipo' => 'textarea', 'max' => 2000, 'filas' => 4],
            ],
            'tarjeta'        => ['titulo' => 'nombreFamilia', 'insignias' => ['tipoVivienda', 'situacionDocumental'],
                                 'lineas' => ['edificio', 'apartamento']],
            'filtros'        => ['tipoVivienda', 'situacionDocumental'],
            'acento'         => ['campo' => 'situacionDocumental', 'mapa' => ['ConDocumento' => 'ok', 'EnProceso' => 'info', 'SinInformacion' => 'alerta']],
            'fecha'          => 'fechaRegistro',
            'extras'         => [
                ['Exportar familias (CSV)', 'censo/exportar', ['tipo' => 'familias']],
                ['Exportar personas (CSV)', 'censo/exportar', ['tipo' => 'personas']],
            ],
        ];
    }

    // ---- Familia (detalle con sus personas) ------------------------------------

    public function verAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $familia = $this->cargar((int)($_GET['id'] ?? 0));
        $personas = (new CensoPersonaModel())->porCenso((int)$familia['idCenso']);

        $this->render($this->vista('ver'), [
            'def'       => $this->def,
            'familia'   => $familia,
            'personas'  => $personas,
            'condiciones' => $this->camposPersona()['condicionEspecial']['opciones'],
        ], $familia['nombreFamilia']);
    }

    // ---- Personas ------------------------------------------------------------------

    public function personaNuevaAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $familia = $this->cargar((int)($_GET['censo'] ?? 0));
        $this->mostrarPersona($familia, 0, [], []);
    }

    public function personaEditarAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $persona = $this->cargarPersona((int)($_GET['id'] ?? 0));
        $familia = $this->cargar((int)$persona['idCenso']);
        $this->mostrarPersona($familia, (int)$persona['idPersona'], $persona, []);
    }

    public function personaGuardarAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $this->exigirPost();

        $personas = new CensoPersonaModel();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $idCenso = (int)$this->cargarPersona($id)['idCenso'];
        } else {
            $idCenso = (int)($_POST['idCenso'] ?? 0);
        }
        $familia = $this->cargar($idCenso);

        [$datos, $errores] = Validador::validar($this->camposPersona(), $_POST);
        if (!isset($errores['cedula']) && $datos['cedula'] !== null) {
            $cedula = Cedula::normalizar($datos['cedula']);
            if ($cedula === null) {
                $errores['cedula'] = 'La cédula no es válida. Ejemplo: V-12345678.';
            }
            $datos['cedula'] = $cedula;
        }
        if ($errores) {
            $this->mostrarPersona($familia, $id, $_POST, $errores);
            return;
        }

        if ($id > 0) {
            $personas->actualizar($id, $datos);
            $this->bitacora('editar', 'censo_persona', $id, 'Familia #' . $idCenso);
        } else {
            $datos['idCenso'] = $idCenso;
            $id = $personas->crear($datos);
            $this->bitacora('crear', 'censo_persona', $id, 'Familia #' . $idCenso);
        }
        Sesion::flash('exito', 'La persona se guardó correctamente.');
        $this->redirigir('censo/ver', ['id' => $idCenso]);
    }

    public function personaEliminarAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $this->exigirPost();

        $persona = $this->cargarPersona((int)($_POST['id'] ?? 0));
        (new CensoPersonaModel())->eliminar((int)$persona['idPersona']);
        $this->bitacora('eliminar', 'censo_persona', (int)$persona['idPersona'], 'Familia #' . $persona['idCenso']);
        Sesion::flash('exito', 'La persona fue eliminada del censo.');
        $this->redirigir('censo/ver', ['id' => $persona['idCenso']]);
    }

    // ---- Estadísticas públicas ------------------------------------------------------

    public function estadisticasAction(): void
    {
        $familias = new CensoModel();
        $personas = new CensoPersonaModel();
        $totales = $familias->totales();

        $this->render('estadisticas', [
            'totales'         => $totales,
            'viviendas'       => $familias->porTipoVivienda(),
            'documentacion'   => $familias->porSituacionDocumental(),
            'etiquetasDoc'    => self::DOCUMENTACION,
            'edades'          => $personas->gruposEtarios(),
            'etiquetasEdad'   => self::GRUPOS,
            'sexos'           => $personas->porSexo(),
            'personasCensadas' => $personas->total(),
        ], 'Estadísticas de la comunidad');
    }

    // ---- Exportación (respaldo en hoja de cálculo) ------------------------------------

    public function exportarAction(): void
    {
        $this->exigirPermiso('censo.gestionar');
        $tipo = ($_GET['tipo'] ?? '') === 'personas' ? 'personas' : 'familias';

        if ($tipo === 'personas') {
            $filas = (new CensoPersonaModel())->todasConFamilia();
            $cabecera = ['Familia', 'Tipo de vivienda', 'Edificio/Tetra', 'Apartamento/Módulo', 'Nombre', 'Cédula',
                'Fecha de nacimiento', 'Edad', 'Sexo', 'Parentesco', 'Condición especial'];
        } else {
            $filas = $this->modelo->listar('', [], 100000, 0);
            $cabecera = ['Familia', 'Tipo de vivienda', 'Edificio/Tetra', 'Apartamento/Módulo', 'Miembros', 'Teléfono',
                'Punto de referencia', 'Documento de propiedad', 'Observaciones', 'Fecha de registro'];
        }
        $this->bitacora('exportar', 'censo', null, $tipo . ' (' . count($filas) . ' filas)');

        $nombre = 'censo_' . $tipo . '_' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");   // BOM: Excel reconoce los acentos
        fputcsv($salida, $cabecera, ';');
        foreach ($filas as $f) {
            $linea = $tipo === 'personas'
                ? [$f['nombreFamilia'], $f['tipoVivienda'], $f['edificio'], $f['apartamento'], $f['nombre'], $f['cedula'],
                   $f['fechaNacimiento'], $f['edad'], $f['sexo'], $f['parentesco'], $f['condicionEspecial']]
                : [$f['nombreFamilia'], $f['tipoVivienda'], $f['edificio'], $f['apartamento'], $f['cantidadMiembros'],
                   $f['telefonoContacto'], $f['direccion'], self::DOCUMENTACION[$f['situacionDocumental']] ?? '',
                   $f['observaciones'], $f['fechaRegistro']];
            fputcsv($salida, array_map([self::class, 'celdaSegura'], $linea), ';');
        }
        fclose($salida);
        exit;
    }

    // ---- Internos ----------------------------------------------------------------------

    /** Evita la inyección de fórmulas al abrir el CSV en Excel/Calc. */
    private static function celdaSegura($valor): string
    {
        $texto = (string)$valor;
        return ($texto !== '' && strpos("=+-@\t\r", $texto[0]) !== false) ? "'" . $texto : $texto;
    }

    private function camposPersona(): array
    {
        return [
            'nombre'            => ['etiqueta' => 'Nombre y apellido', 'tipo' => 'text', 'requerido' => true, 'max' => 100],
            'cedula'            => ['etiqueta' => 'Cédula', 'tipo' => 'text', 'max' => 15,
                                    'ayuda' => 'Opcional: los niños pueden no tenerla.'],
            'fechaNacimiento'   => ['etiqueta' => 'Fecha de nacimiento', 'tipo' => 'date', 'requerido' => true, 'noFuturo' => true],
            'sexo'              => ['etiqueta' => 'Sexo', 'tipo' => 'select', 'requerido' => true,
                                    'opciones' => ['Femenino' => 'Femenino', 'Masculino' => 'Masculino']],
            'parentesco'        => ['etiqueta' => 'Parentesco con el jefe(a) de familia', 'tipo' => 'select', 'requerido' => true,
                                    'opciones' => array_combine(
                                        ['Jefe(a) de familia', 'Cónyuge', 'Hijo(a)', 'Padre o madre', 'Hermano(a)', 'Abuelo(a)', 'Nieto(a)', 'Otro familiar', 'Sin parentesco'],
                                        ['Jefe(a) de familia', 'Cónyuge', 'Hijo(a)', 'Padre o madre', 'Hermano(a)', 'Abuelo(a)', 'Nieto(a)', 'Otro familiar', 'Sin parentesco']
                                    )],
            'condicionEspecial' => ['etiqueta' => 'Condición especial', 'tipo' => 'select', 'requerido' => true, 'defecto' => 'Ninguna',
                                    'opciones' => ['Ninguna' => 'Ninguna', 'Discapacidad' => 'Discapacidad',
                                                   'EnfermedadCronica' => 'Enfermedad crónica', 'Otra' => 'Otra']],
        ];
    }

    private function cargarPersona(int $id): array
    {
        $persona = $id > 0 ? (new CensoPersonaModel())->buscar($id) : null;
        if ($persona === null) {
            $this->noEncontrado();
        }
        return $persona;
    }

    private function mostrarPersona(array $familia, int $id, array $valores, array $errores): void
    {
        $this->render('persona_form', [
            'familia'  => $familia,
            'id'       => $id,
            'campos'   => $this->camposPersona(),
            'valores'  => $valores,
            'errores'  => $errores,
        ], $id > 0 ? 'Editar persona' : 'Agregar persona');
    }
}
