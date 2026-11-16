---
name: ciberseguridad-web-comunitaria
description: >-
  Reglas de ciberseguridad del sistema comunitario (PHP + MySQL en hosting compartido) con los controles que ya existen y cómo no romperlos. Úsala al tocar autenticación, sesiones, roles y permisos, formularios, consultas SQL, subida o descarga de archivos, respaldos, cabeceras HTTP o .htaccess, configuración, bitácora, exportaciones, datos personales del censo, o al revisar el código en busca de vulnerabilidades (OWASP: inyección, XSS, CSRF, control de acceso, carga de archivos).
---

# Ciberseguridad — sitio comunitario

## Qué protegemos y de quién
- **Datos personales de vecinos** (censo: nombres, cédulas, teléfonos, condiciones de salud; cuentas con claves).
- **Registro abierto**: cualquiera puede crear una cuenta (siempre `Consultor`). Es superficie de ataque.
- **Subidas de archivos** de voceros no técnicos; **respaldos** que contienen toda la base de datos.
- **Hosting compartido**: sin control del servidor; la defensa vive en el código y en los `.htaccess`.
- Marco legal citado en la tesis: **Ley Especial contra los Delitos Informáticos** (acceso indebido, sabotaje, espionaje informático, fraude). Una fuga de datos del censo es un incidente real para personas reales.

**Principio rector: denegar por defecto, validar en el servidor, minimizar lo que se expone.** Ocultar un botón NO es un control de acceso.

## Controles existentes y cómo mantenerlos
| Riesgo (OWASP) | Control en el código | Regla al modificar |
|---|---|---|
| **Control de acceso** | `Controller::antes()` (política por módulo: público si está en `config('publico')`, si no exige sesión); `exigirPermiso()`; en `AdminController` el mapa `PERMISOS` (**por defecto exige `usuarios.gestionar`**); permisos en `core/{Consultor,VoceroComunal,Administrador}.php` | Toda acción nueva que lea o cambie datos privados llama a `exigirPermiso('…')`. Un perfil superior solo **amplía** permisos. El censo nominal exige `censo.gestionar` (`permisoLectura`) |
| **Inyección SQL** | PDO con consultas preparadas, `ATTR_EMULATE_PREPARES=false` (`config/database.php`); `CrudModel` filtra columnas por listas blancas `$columnas/$buscables/$filtrables`; `LIKE` con `addcslashes` | **Nunca** concatenes entrada en SQL. Solo se interpolan enteros ya convertidos con `(int)` y nombres de columna de listas blancas. Parámetros nombrados únicos (sin repetir) |
| **XSS** | `e()` en toda salida; `parrafos()` escapa y arma párrafos; **CSP** sin `unsafe-inline` ni `unsafe-eval` (`index.php`); `X-Content-Type-Options: nosniff` | Imprime siempre con `e()`. Prohibido `echo $_GET…`, `style=`, `onclick=`, `<script>` en línea, `innerHTML` con datos |
| **CSRF** | `Csrf::campo()` en el formulario y `exigirPost()` en la acción (valida método POST + token con `hash_equals`); cookie `SameSite=Lax` | **Todo** `<form method="post">` lleva `<?= Csrf::campo() ?>` y su acción llama `exigirPost()`. Nada que cambie estado por GET (el cierre de sesión es POST) |
| **Autenticación** | `password_hash/verify` (bcrypt), rehash automático; bloqueo tras 5 intentos / 15 min (`UsuarioModel::registrarFallo`); mensaje único «cédula/correo o clave no son correctos»; hash falso para igualar tiempos; regeneración del id de sesión al ingresar; pregunta de seguridad con respuesta **hasheada** | No reveles si un usuario existe. No compares claves con `==`. No registres claves ni respuestas en logs. Mantén `session_regenerate_id(true)` en `AuthService::abrirSesion` |
| **Sesión** | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, modo estricto, caducidad por inactividad (`Sesion::iniciar`) | No muevas el id de sesión a la URL; no guardes datos sensibles en `$_SESSION` más allá del id de usuario |
| **Subidas** | `ArchivoService::guardar`: tipo real por `finfo` (nunca por extensión), lista blanca de tipos, tamaño máximo, nombre aleatorio, `chmod 640`, imágenes re-codificadas (elimina GPS/EXIF) | Un tipo nuevo se añade a `DOCUMENTOS`/`MULTIMEDIA` solo si es seguro de servir. **Prohibido** permitir `.php`, `.html`, `.svg`, `.js` |
| **Entrega de archivos** | `ArchivoService::enviar` desde PHP con `nosniff`, `Content-Disposition` correcto (solo PDF/imagen en línea) y verificación de permisos; `storage/` bloqueado por `.htaccess` | Nunca enlaces directo a `storage/`. Comprueba el permiso **antes** de enviar (documentos `publico=0`) |
| **Configuración** | `.htaccess` en la raíz y en `config/ core/ features/ database/ storage/ cron/`; `debug=false` por defecto; `config.local.php` en `.gitignore`; `install.php` se autoelimina | Carpeta nueva con código o datos ⇒ copia el `.htaccess` de denegar. Nunca subas credenciales. Verifica que `install.php` no exista en producción |
| **Exportaciones** | CSV con `celdaSegura()` (neutraliza `= + - @` iniciales) y bitácora de cada exportación | Todo export nuevo neutraliza fórmulas y exige permiso |
| **Respaldos** | Solo `respaldos.gestionar`; nombre validado con `RespaldoService::nombreValido` (regex estricta); descarga por PHP | Los respaldos contienen hashes y datos personales: no los dejes en carpetas públicas ni los envíes por canales abiertos |
| **Registro y abuso** | Campo trampa (*honeypot*), validaciones del servidor, registro siempre como `Consultor` | No aceptes `rol` ni `activo` desde el formulario. Cualquier cambio de rol pasa por `AdminController` |
| **Trazabilidad** | `BitacoraModel::registrar` (no falla la petición); `creadoPor` en el contenido | Registra altas/bajas/cambios de permisos/respaldos/exportaciones. **Nunca** claves, tokens ni respuestas de seguridad |
| **Navegación sin recarga** | `assets/js/navegacion.js` solo pide el mismo origen y usa `DOMParser` (no ejecuta scripts) | No uses `eval`, `new Function` ni inyectes HTML de fuentes externas |

## Privacidad (minimización)
- El público ve **solo estadísticas agregadas** del censo (`CensoController::estadisticasAction`); jamás nombres, cédulas, teléfonos ni condiciones de salud. El buscador **no** indexa el censo.
- Lo que se publica (teléfonos de emprendimientos/organizaciones, fotos) requiere autorización de los titulares; las fotos de menores, de sus representantes. Las ayudas de los formularios ya lo advierten: manténlas.
- Agrega solo los campos personales que el módulo necesita. Cada dato nuevo del censo es una responsabilidad nueva.

## Prohibido en este proyecto
`eval`, `assert` con cadenas, `exec/shell_exec/system/passthru/proc_open`, `unserialize` de datos externos, `include/require` con rutas derivadas de la entrada (los nombres de vista se validan con regex en `Controller::capturar`), `extract($_GET|$_POST)`, `md5/sha1` para claves, `rand()` para tokens (usa `random_bytes`/`random_int`), desactivar `display_errors` solo en pantalla pero imprimir excepciones, `@` para silenciar errores de seguridad, claves o tokens en el código.

## Cómo probar seguridad (resumen; recetas en [pruebas.md](pruebas.md))
1. **Matriz rol × ruta**: visitante, consultor, vocero, administrador contra cada ruta nueva (`GET` y `POST`): lo prohibido debe dar 302 a login o 403.
2. **CSRF**: el mismo POST sin token y con token falso debe rechazarse sin efecto.
3. **XSS**: guarda `<script>alert(1)</script>` y `"><img src=x onerror=alert(2)>` en cada campo de texto nuevo; debe verse como texto.
4. **Inyección**: `'` y `' OR 1=1 --` en `q`, filtros e ids; nada de errores SQL ni resultados extra.
5. **Archivos**: sube `.php` renombrado a `.pdf`, HTML como `.pdf`, imagen corrupta, archivo mayor al límite; todos deben rechazarse y no dejar archivos.
6. **Autenticación**: 5 claves malas ⇒ bloqueo; mensajes idénticos para usuario inexistente y clave mala.
7. **Servidor**: con Apache, `curl` a `config/`, `core/`, `database/`, `storage/…` debe dar 403/404.

## Antes de cada commit
- [ ] ¿Cada acción nueva tiene `exigirPermiso`/`exigirLogin` apropiado y, si cambia datos, `exigirPost()`?
- [ ] ¿Todo `<form method="post">` lleva `Csrf::campo()`?
- [ ] ¿Toda salida va con `e()`? ¿Hay `style=`/`<script>` en línea?
- [ ] ¿Ninguna consulta concatena entrada?
- [ ] ¿Las subidas pasan por `ArchivoService` y los archivos se sirven por PHP?
- [ ] ¿Se expone algún dato personal a visitantes?
- [ ] ¿Se registra en bitácora sin incluir secretos?
- [ ] ¿`git status` limpio de credenciales (`config.local.php`, claves, respaldos)?
- [ ] ¿Pasó la batería de pruebas de seguridad?

## Si ocurre un incidente
Desactiva las cuentas involucradas (`Administración → Usuarios`), cambia claves, revisa la **bitácora** y los respaldos, restaura desde un respaldo anterior si hubo alteración, y notifica a los voceros afectados. Documenta qué pasó y qué se corrigió.
