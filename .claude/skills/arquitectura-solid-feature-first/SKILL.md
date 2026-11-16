---
name: arquitectura-solid-feature-first
description: >-
  Reglas de arquitectura del sistema comunitario (PHP sin frameworks): estructura Feature-First y principios SOLID aplicados con ejemplos reales del repositorio. Úsala al crear un módulo o feature nuevo, mover o dividir código, decidir en qué carpeta va una clase o vista, añadir tablas o columnas, agregar permisos o roles, o al revisar si un cambio respeta la arquitectura (controlador/modelo/servicio, dependencias entre módulos, acoplamiento).
---

# Arquitectura — Feature-First + SOLID

El sistema agrupa el código **por característica de negocio**, no por capa técnica. Aquí está el mapa y las reglas para no romperlo. Para un módulo nuevo, sigue la receta y copia la plantilla de [modulo-nuevo.md](modulo-nuevo.md).

## Mapa del repositorio
```
index.php              Punto de entrada único (cabeceras de seguridad, sesión, Router)
config/                config.php (valores por defecto), config.local.php (secretos, fuera de git), database.php (PDO Singleton)
core/                  Compartido por TODOS los módulos: Router, Controller, CrudController, Model, CrudModel,
                       Validador, Csrf, Sesion, ArchivoService, Cedula, jerarquía Usuario, helpers.php, views/ (layout, crud/, errores/)
features/<modulo>/     Un módulo = su controlador + modelo(s) + servicio(s) + views/
  auth inicio historia censo infraestructura organizaciones emprendimientos noticias repositorio busqueda admin
assets/                css/main.css, js/, img/
database/              schema.sql (fuente de verdad del esquema), seed.sql
storage/               uploads/ y backups/ (bloqueados por .htaccess; solo se sirven vía PHP)
cron/ · install.php    Respaldo por consola · instalador de una sola vez
```

## Convenciones y autocarga
- Ruta `?r=<modulo>/<accion>` → `<Modulo>Controller::<accion>Action()` (clase en `features/<modulo>/<modulo>_controller.php`). Solo se pueden invocar métodos que terminan en `Action` (ver `core/Router.php`).
- **Autocarga** (`core/bootstrap.php`): clase → archivo en *snake_case* dentro de `features/*/` (`CensoPersonaModel` → `censo_persona_model.php`) o en `core/<Clase>.php`. No uses `require` manual de clases.
- Nombres: `*_controller.php`, `*_model.php`, `*_service.php`, vistas en `features/<modulo>/views/*.php`. Identificadores del dominio en **español**.
- Las tablas y columnas siguen `schema.sql` (camelCase en columnas: `fechaRegistro`, `creadoPor`).

## SOLID con ejemplos de este repositorio
| Principio | Cómo se cumple aquí | Cómo lo rompen (evítalo) |
|---|---|---|
| **S** Responsabilidad única | Controlador = HTTP (entrada, permisos, render); **Modelo** = SQL; **Servicio** = reglas con varios pasos (`AuthService`, `RespaldoService`, `ArchivoService`); `Validador` = validar/sanear | SQL en un controlador o vista; validación dentro del modelo; lógica de negocio en `layout.php` |
| **O** Abierto/Cerrado | Un módulo CRUD nuevo es **una definición** (`CrudController::definicion()` + un `CrudModel` con listas blancas); no se toca el núcleo | Editar `CrudController` con `if ($feature === 'x')` |
| **L** Sustitución de Liskov | `Consultor ⊂ VoceroComunal ⊂ Administrador`: cada perfil **solo amplía** `permisos()`; `Visitante` es un objeto nulo sin permisos. Cualquiera sirve donde se espera un `Usuario` | Un perfil hijo que *quita* permisos o lanza excepciones; comprobar `$usuario instanceof Administrador` en vez de `puede('…')` |
| **I** Segregación de interfaces | Las vistas y el menú dependen de **permisos pequeños** (`puede('censo.gestionar')`), no de roles; el consultor nunca ve controles de gestión | Mostrar botones de gestión a todos y fallar al hacer clic |
| **D** Inversión de dependencias | `Model` recibe `PDO` por constructor (`new Model(?PDO $db = null)`); `Database` es la fuente por defecto; los servicios reciben sus modelos por constructor (`RespaldoService`, `AuthService`) | `Database::getInstance()` dentro de métodos de negocio; `new PDO(...)` en un controlador |

## Receta: agregar un módulo nuevo (p. ej. "alertas")
1. **Esquema**: añade la tabla en `database/schema.sql` (InnoDB, utf8mb4, `creadoPor` con FK `ON DELETE SET NULL` si aplica) y anótalo en el README.
2. **Modelo**: `features/alertas/alerta_model.php` extendiendo `CrudModel` (`$tabla`, `$pk`, `$columnas`, `$buscables`, `$filtrables`, `$orden`). Las listas blancas son la defensa contra inyección: solo columnas que existan y se puedan escribir.
3. **Controlador**: `features/alertas/alertas_controller.php` extendiendo `CrudController` con `definicion()` (campos, tarjeta, filtros, permiso). La clase se llama `AlertasController` porque la ruta es `alertas/…`.
4. **Visibilidad**: si es público, agrega `'alertas'` a `config.php → publico`; si no, queda solo para sesión iniciada. Permisos de escritura: reutiliza `contenido.gestionar` o crea uno nuevo en `VoceroComunal::permisos()`.
5. **Navegación**: enlace en `core/views/layout.php` (arreglos `$comunidad`/`$resto`), acceso en `features/inicio/inicio_controller.php` y, si procede, en `features/busqueda/busqueda_controller.php`.
6. **Pruebas**: matriz rol × ruta, CSRF, XSS y validación (ver skill `ciberseguridad-web-comunitaria`), más la revisión de interfaz (skill `experiencia-usuario-comunitaria`).
7. **Documenta**: README (módulos y permisos).
Si el módulo no encaja en CRUD (subidas, flujos de varios pasos), extiende `Controller` y mueve las reglas a un `*_service.php`.

## Reglas de dependencia
- `features/*` puede depender de `core/` y `config/`. **Un módulo no llama a las clases de otro**, salvo los agregadores de solo lectura `inicio` y `busqueda` (y `admin`, que consulta modelos para su panel).
- `core/` **no** depende de ningún módulo, con una excepción histórica: `Controller` usa `AuthService` (de `features/auth`) y `BitacoraModel`. No añadas más; si hace falta algo nuevo en el núcleo, crea una abstracción en `core/`.
- Vistas: solo presentación. Prohibido SQL, `new Model()` o reglas de negocio en `views/` (los datos llegan en `$datos`). Escapa siempre con `e()`.
- Estado global: solo la sesión (`$_SESSION` mediante `Sesion`, `Csrf`) y `config()`. Nada de variables globales ni singletons nuevos.
- Una acción = una responsabilidad: validar → autorizar → persistir → bitácora → `Sesion::flash` → `redirigir` (patrón *Post/Redirect/Get*).

## Esquema de base de datos
- **No hay migraciones**: `schema.sql` es la fuente de verdad. Al cambiarlo, (a) usa `CREATE TABLE IF NOT EXISTS`, (b) escribe en el README el `ALTER TABLE` para instalaciones existentes, (c) mantén `seed.sql` consistente, (d) prueba la **restauración** de un respaldo (`RespaldoService`).
- Nunca cambies el tipo de una columna con datos reales sin plan de conversión. Prefiere columnas nuevas opcionales.
- Compatibilidad: MySQL 5.7+/MariaDB 10.3+ y modo estricto (`ONLY_FULL_GROUP_BY`).

## Lista de revisión de código
- [ ] ¿Cada clase tiene una sola razón para cambiar? ¿Está en la carpeta del módulo correcto?
- [ ] ¿La lógica nueva está en modelo/servicio y no en controlador o vista?
- [ ] ¿Se reutilizó `CrudController`/`Validador`/helpers antes de escribir código nuevo?
- [ ] ¿Las dependencias van hacia `core/` y no entre módulos?
- [ ] ¿Los permisos se comprueban con `puede()` y se aplican en el servidor (`exigirPermiso`), no solo ocultando botones?
- [ ] ¿`schema.sql`, README y pruebas se actualizaron?
- [ ] ¿Funciona en PHP 8.0+ (sin `readonly`, enums ni `never`)?
- [ ] ¿Los archivos nuevos pasan `php -l`?

## Antipatrones frecuentes
`if ($rol === 'Administrador')` por todas partes · consultas con variables concatenadas · copiar y pegar un CRUD en vez de usar `CrudController` · helpers que leen `$_POST` directamente · constantes mágicas (usa `config()`) · lógica de permisos duplicada en la vista y el controlador.
