# Sitio web comunitario · Urbanización José Antonio Anzoátegui

Sistema web para sistematizar y preservar la información de la comunidad (historia, censo, infraestructura,
organizaciones, emprendimientos, documentos y galería). PHP + MySQL, CSS/JS nativos, *mobile-first*,
pensado para **hosting compartido** y para celulares de gama baja con datos móviles intermitentes.

- Contexto: proyecto socio integrador de la UPTJAA (diagnóstico, requisitos y diseño de la comunidad).
- Requisitos del servidor: **PHP 8.0+** (extensiones `pdo_mysql`, `mbstring`, `fileinfo`; recomendadas `gd` y `zip`), **MySQL 5.7+ / MariaDB 10.3+**, Apache con `.htaccess`.
- Sin Composer, sin frameworks, sin dependencias externas.

## Instalación (hosting compartido)

1. Cree una base de datos y un usuario desde el panel del hosting (cPanel → *MySQL Databases*).
2. Suba todos los archivos al directorio público (`public_html` o una subcarpeta).
3. Copie `config/config.sample.php` como `config/config.local.php` y escriba los datos de la base de datos.
4. Abra `https://su-sitio/install.php`: crea las tablas, carga la reseña histórica de ejemplo y crea el **primer administrador**.
   El instalador se borra solo; si no puede, **elimínelo a mano**.
5. Verifique que `storage/uploads/` y `storage/backups/` tengan permiso de escritura (755 o 775).
6. (Recomendado) Programe el respaldo semanal en cPanel → *Tareas Cron*:
   `0 3 * * 1  php /home/USUARIO/public_html/cron/respaldo.php`
   Sin cron, el sistema se respalda solo con la primera visita pasados 7 días.

Alternativa sin instalador: importe `database/schema.sql` (y opcionalmente `database/seed.sql`) desde phpMyAdmin.

## Perfiles y permisos

| Perfil | Puede |
|---|---|
| **Visitante** (sin cuenta) | Ver historia, infraestructura, organizaciones, emprendimientos, noticias, documentos públicos y galería; **solo estadísticas** del censo; buscar. |
| **Consultor** (registro abierto) | Lo anterior + documentos marcados "solo registrados". |
| **Vocero comunal** | Lo anterior + cargar/editar contenido, **censo nominal** (familias y personas, exportar CSV), documentos y galería. |
| **Administrador** | Lo anterior + usuarios y perfiles, respaldos, bitácora. |

Cada perfil superior solo **amplía** los permisos del inferior (`core/Consultor.php` → `VoceroComunal.php` → `Administrador.php`).
El registro abierto siempre crea Consultores; un administrador asigna a los voceros.
Qué módulos son públicos se cambia en `config.php` → `publico` (sobrescribir en `config.local.php`).

## Estructura (Feature-First)

```
index.php            Punto de entrada (router: index.php?r=modulo/accion)
config/              Configuración y conexión PDO (Singleton)
core/                Núcleo compartido: Router, Controller, CrudController/CrudModel, Validador,
                     Csrf, Sesion, ArchivoService, jerarquía de usuarios
features/<modulo>/   Cada módulo con su controlador, modelo(s) y vistas (views/)
  auth  inicio  historia  censo  infraestructura  organizaciones
  emprendimientos  noticias  repositorio  busqueda  admin
assets/              main.css (variables de la paleta oficial) y app.js (mejoras opcionales)
database/            schema.sql, seed.sql
storage/             uploads/ y backups/ (protegidos por .htaccess; solo se sirven vía PHP)
cron/respaldo.php    Respaldo por consola
install.php          Instalador de una sola vez
```

Agregar un módulo nuevo (p. ej. "alertas") = crear `features/alertas/` con un modelo que extienda
`CrudModel` y un controlador que extienda `CrudController` devolviendo su definición de campos;
no se modifica código existente.

## Decisiones de diseño respecto al planteamiento inicial

- **Tablas nuevas:** `censo_persona` (personas por familia), `organizacion`, `noticia`, `multimedia`, `bitacora`.
- **Columnas nuevas:** usuarios (`preguntaSeguridad`, `respuestaSeguridad`, `activo`, bloqueo por intentos),
  censo (`tipoVivienda`, `edificio`, `apartamento`, `situacionDocumental`; `direccion` pasa a ser opcional),
  y `creadoPor` en las tablas de contenido. `respaldo` registra archivo, tamaño y mensaje de error.
- Cada módulo agrupa varias vistas en `views/` en lugar de un único `*_view.php`.

## Seguridad (resumen)

Consultas preparadas (PDO) con listas blancas de columnas · claves con `password_hash` · bloqueo tras 5 intentos fallidos ·
sesión con cookie `HttpOnly`/`SameSite` y regeneración de ID al ingresar · token CSRF en todo formulario ·
escape de salida (XSS) y CSP sin scripts/estilos en línea · subidas validadas por contenido real (no por extensión),
guardadas con nombre aleatorio fuera del alcance directo del servidor, con imágenes re-codificadas (se elimina el GPS) ·
exportación CSV protegida contra inyección de fórmulas · estadísticas públicas sin datos personales.

## Respaldos

Cada respaldo es un `.zip` con `base_de_datos.sql` y los archivos subidos. Se crean cada 7 días (`config → respaldos.dias`),
se conservan los 8 últimos y el administrador puede crearlos y descargarlos en **Administración → Respaldos**.
**Descargue copias con regularidad y guárdelas fuera del servidor**: un respaldo que vive solo en el mismo servidor
se perdería con él. Restaurar: importar `base_de_datos.sql` en phpMyAdmin y copiar `archivos/` a `storage/uploads/`.

## Notas operativas

- Límite de subida: lo fija el servidor (`upload_max_filesize` / `post_max_size`). `.user.ini` pide 32 MB; si el hosting
  lo ignora, ajuste el valor en el panel de PHP. El sitio muestra el límite real al subir.
- El teléfono de organizaciones y emprendimientos se publica: pida autorización a sus titulares.
- Las fotos de menores requieren autorización de sus representantes.
