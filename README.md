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

## Ejecutar en un Codespace nuevo (para revisión o demostración)
Necesita una cuenta de GitHub con acceso a este repositorio e internet.

1. Acepte la invitación al repositorio (llega por correo).
2. En GitHub, botón **Code → Codespaces → Create codespace on main**.
3. Espere a que termine la preparación (unos minutos). Instala todo y carga datos de ejemplo ficticios.
   Está lista cuando la terminal muestra `Listo. Ejecute ./iniciar.sh`.
4. En la terminal escriba `./iniciar.sh` y abra el puerto **8000** (pestaña *Ports* → icono del globo).
5. **Solo la primera vez:** agregue `/install.php` al final de la dirección y cree su cuenta de administrador.

Para los días siguientes (incluido el de la revisión): abra **el mismo** Codespace desde
[github.com/codespaces](https://github.com/codespaces) y ejecute `./iniciar.sh`. No cree uno nuevo ni lo borre,
porque los datos registrados viven dentro de él. GitHub elimina los Codespaces que pasan mucho tiempo sin usarse
(30 días por defecto).

- Cuentas de prueba: `vocero@ejemplo.test` y `consultor@ejemplo.test`, clave `Ejemplo-2026`.
- Deje el puerto 8000 en **Private** (es lo predeterminado).
- El instalador se borra solo al usarlo; no suba ese cambio al repositorio.

## Iniciar el sistema (desarrollo / Codespaces)

Una vez instalado, para iniciar el sistema solo se ejecuta:

```bash
./iniciar.sh
```

Arranca MariaDB (si está apagada) y el servidor PHP en `http://localhost:8000`. Para otro puerto: `./iniciar.sh 8080`.
Usa el PHP del sistema (`/usr/bin/php`), que incluye `pdo_mysql`; el PHP 8.4 de Codespaces no lo trae.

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
assets/              main.css (paleta oficial, componentes), app.js y navegacion.js (mejoras opcionales), img/ (emblema, iconos)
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

## Datos de ejemplo (solo desarrollo)
Para probar el sistema con información ficticia (familias, personas, noticias, obras, organizaciones, emprendimientos y dos cuentas de prueba):

```bash
php database/datos_ejemplo.php            # carga (pide confirmar con SI); --familias=60 cambia la cantidad
php database/datos_ejemplo.php --quitar   # borra solo lo que cargó, nunca tus datos reales
```
Cuentas: `vocero@ejemplo.test` y `consultor@ejemplo.test`, clave `Ejemplo-2026`. No lo uses en producción (borra `database/datos_ejemplo.php` del servidor).

## Formatos de los campos
Las reglas viven en `core/Formato.php` y se activan en la definición de cada campo (`core/Validador.php`); el servidor siempre valida y el navegador solo ayuda (`core/views/crud/_campos.php` + `assets/js/app.js`):
- `'formato' => 'nombre'` (+ `'palabras' => 2` si exige nombre y apellido): solo letras, mayúscula inicial en cada palabra ("María de los Ángeles").
- `'formato' => 'titulo'`: mayúscula inicial por palabra sin tocar siglas (negocios, organizaciones, ubicaciones). `'formato' => 'codigo'`: edificio/apartamento ("3-B").
- `'tipo' => 'tel'`: teléfono venezolano de 11 dígitos, se guarda como `0414-1234567`. `'tipo' => 'email'`: minúsculas y dominio completo.
- `'tipo' => 'cedula'`: selector V/E + solo números; se guarda como `V-12345678`.

## Imágenes de la reseña histórica
Cada sección de `resena_historica` puede llevar `imagen` (nombre base), `imagenAlt` y `imagenPie`. Los archivos están en `assets/img/historia/<imagen>-800.jpg` (y opcionalmente `-1200.jpg`).
Las instalaciones nuevas ya lo traen; si la base de datos ya estaba instalada, ejecuta **una vez** `database/migraciones/2026-11-17_resena_imagenes.sql` (phpMyAdmin → SQL).

## Navegación sin recarga
Al cambiar de pantalla, `assets/js/navegacion.js` pide la página en segundo plano y reemplaza solo el contenido
(sin parpadeo, con barra de carga, historial y scroll correctos). Es una **mejora progresiva**: sin JavaScript, o si algo falla,
los enlaces y formularios funcionan como siempre. Reglas para quien programe:
- Los enlaces que devuelven un **archivo** (PDF, zip, CSV, imagen completa) llevan `data-sin-boost`.
- El JavaScript propio de una pantalla se reinicia escuchando el evento `pagina:cargada` (el `<body>` se reemplaza).
- Los `<script>` van en `<head>` (ver `core/views/layout.php`), nunca en el `<body>`.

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

## Guías para el equipo (skills de Claude Code)
En `.claude/skills/` hay tres guías que Claude Code carga solo cuando el trabajo lo requiere:
- `experiencia-usuario-comunitaria` — diseño, accesibilidad, formularios, lenguaje y rendimiento móvil.
- `arquitectura-solid-feature-first` — estructura por módulos, SOLID y receta (con plantilla) para agregar un módulo nuevo.
- `ciberseguridad-web-comunitaria` — controles de seguridad existentes, qué no romper y recetas de pruebas.
Funcionan también como documentación para el equipo: léanlas antes de cambiar cosas sensibles.

## Notas operativas

- Límite de subida: lo fija el servidor (`upload_max_filesize` / `post_max_size`). `.user.ini` pide 32 MB; si el hosting
  lo ignora, ajuste el valor en el panel de PHP. El sitio muestra el límite real al subir.
- El teléfono de organizaciones y emprendimientos se publica: pida autorización a sus titulares.
- Las fotos de menores requieren autorización de sus representantes.
