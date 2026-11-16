# Plantilla: módulo nuevo "alertas" (CRUD)

Ejemplo completo y mínimo, siguiendo las convenciones del repositorio. Sustituye *alerta/alertas* por el nombre de tu módulo.

## 1. Esquema — `database/schema.sql`
```sql
CREATE TABLE IF NOT EXISTS alerta (
    idAlerta         INT AUTO_INCREMENT PRIMARY KEY,
    titulo           VARCHAR(150) NOT NULL,
    mensaje          TEXT NOT NULL,
    nivel            ENUM('Informativa','Importante','Urgente') NOT NULL DEFAULT 'Informativa',
    creadoPor        INT NULL,
    fechaPublicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_alerta_fecha (fechaPublicacion),
    CONSTRAINT fk_alerta_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
Para instalaciones ya existentes, documenta en el README que ejecuten ese mismo `CREATE TABLE`.

## 2. Modelo — `features/alertas/alerta_model.php`
```php
<?php
class AlertaModel extends CrudModel
{
    protected string $tabla = 'alerta';
    protected string $pk = 'idAlerta';
    protected array $columnas = ['titulo', 'mensaje', 'nivel', 'creadoPor'];   // lista blanca de escritura
    protected array $buscables = ['titulo', 'mensaje'];                         // columnas del buscador
    protected array $filtrables = ['nivel'];                                    // filtros por igualdad
    protected string $orden = 'fechaPublicacion DESC, idAlerta DESC';
}
```

## 3. Controlador — `features/alertas/alertas_controller.php`
```php
<?php
class AlertasController extends CrudController
{
    protected function definicion(): array
    {
        return [
            'modelo'   => new AlertaModel(),
            'singular' => 'alerta',
            'plural'   => 'Alertas comunitarias',
            'femenino' => true,                       // "Nueva alerta"
            'permiso'  => 'contenido.gestionar',      // quién crea/edita/elimina
            'autor'    => true,                       // guarda creadoPor al crear
            'campos'   => [
                'titulo'  => ['etiqueta' => 'Título', 'tipo' => 'text', 'requerido' => true, 'max' => 150],
                'nivel'   => ['etiqueta' => 'Nivel', 'tipo' => 'select', 'requerido' => true, 'defecto' => 'Informativa',
                              'opciones' => ['Informativa' => 'Informativa', 'Importante' => 'Importante', 'Urgente' => 'Urgente']],
                'mensaje' => ['etiqueta' => 'Mensaje', 'tipo' => 'textarea', 'requerido' => true, 'filas' => 6,
                              'ayuda' => 'Deja una línea en blanco para separar párrafos.'],
            ],
            'tarjeta'  => ['titulo' => 'titulo', 'insignias' => ['nivel'], 'extracto' => 'mensaje'],
            'filtros'  => ['nivel'],
            'acento'   => ['campo' => 'nivel', 'mapa' => ['Informativa' => 'info', 'Importante' => 'alerta', 'Urgente' => 'alerta']],
            'fecha'    => 'fechaPublicacion',
        ];
    }
}
```
Con esto ya existen: listado con búsqueda/filtro/paginación (`?r=alertas/index`), detalle, formulario, guardar, eliminar (POST + CSRF + permiso), bitácora y mensajes. Claves opcionales: `permisoLectura` (restringe también la lectura), `extras` (botones del encabezado), vistas propias en `features/alertas/views/{index,ver,form}.php`.

## 4. Conectarlo
- **Público**: añade `'alertas'` al arreglo `publico` de `config/config.php` (o déjalo fuera para exigir sesión).
- **Menú**: en `core/views/layout.php` agrega `['alertas/index', 'Alertas', 'alertas']` a `$resto` (o `$comunidad`).
- **Inicio**: una entrada en `$todos` de `features/inicio/inicio_controller.php` (con un icono del sprite).
- **Buscador** (opcional): un bloque `$visible('alertas')` en `features/busqueda/busqueda_controller.php`.

## 5. Verificación mínima
- `php -l` a los archivos nuevos y carga de `?r=alertas/index` como visitante, consultor, vocero y administrador.
- Matriz de permisos: visitante/consultor → `nuevo`, `guardar`, `eliminar` deben dar 302/403; vocero → 200.
- Crear con título `<script>alert(1)</script>` y comprobar que se muestra escapado.
- POST sin token CSRF → rechazado. Entradas inválidas (campo vacío, `nivel` inexistente) → mensajes de error.
