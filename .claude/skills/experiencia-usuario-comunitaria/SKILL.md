---
name: experiencia-usuario-comunitaria
description: >-
  Guía de experiencia de usuario y diseño visual del sitio comunitario de la Urb. José Antonio Anzoátegui. Úsala al crear o modificar pantallas, formularios, estilos CSS, textos y mensajes de la interfaz, menús, tarjetas, tablas, avisos, iconos, navegación o accesibilidad, y al revisar si una pantalla funciona bien en celulares de gama baja, con conexión intermitente o para adultos mayores.
---

# Experiencia de usuario — sitio comunitario

Este sitio lo usan vecinos reales, no técnicos. Cada decisión de interfaz debe poder defenderse con los datos del diagnóstico de la tesis (UPTJAA).

## Para quién diseñamos
| Dato del diagnóstico | Consecuencia de diseño |
|---|---|
| 93 % usa smartphone; solo 33 % tiene computadora | **Mobile-first**: se diseña a 375 px y luego se amplía |
| 40 % tiene conexión que se corta | Páginas livianas, nada que dependa de librerías externas, sin pérdida de lo escrito |
| Adultos mayores con teléfonos básicos | Funciona **sin JavaScript**, botones grandes, lenguaje simple |
| Los jóvenes (32,5 %) sí dominan lo digital | La interfaz puede ser moderna, pero nunca a costa de lo anterior |

## Reglas duras (no negociables)
1. **Áreas táctiles ≥ 48 px** de alto en todo lo interactivo (`--alto-tactil` en `assets/css/main.css`).
2. **Texto base 16 px**, fuente del sistema (`system-ui`…). Sin fuentes web.
3. **Sin JavaScript todo debe funcionar**: el JS solo mejora (`assets/js/app.js`, `assets/js/navegacion.js`). Nunca pongas lógica imprescindible solo en JS.
4. **CSP estricto**: prohibido `style="…"`, `<script>` en línea y `onclick=`. Los estilos van en `main.css`; los scripts en `assets/js/`. Para dar estilo dinámico usa clases.
5. **Contraste AA** (4,5:1 texto, 3:1 controles). Texto **oscuro** sobre coral, nunca blanco.
6. **Sin dependencias externas** (CDN, fuentes, librerías). Todo en `assets/`.
7. **Presupuesto**: `main.css` ≈ 30 KB sin comprimir (hoy 29,5 KiB, 7 KB con gzip) — no lo hagas crecer sin quitar algo; JS total < 20 KB (hoy ~15 KB); imágenes re-codificadas por `ArchivoService`.

## Lenguaje y mensajes
- Español claro, tuteo, frases cortas, sin tecnicismos ("clave", no "contraseña hash"; "vecino", no "usuario final").
- Un error debe decir **qué pasó y qué hacer**: ✘ «Datos inválidos» → ✔ «La cédula debe tener solo números, por ejemplo 12345678».
- Mensajes flash con `Sesion::flash('exito'|'error'|'info'|'alerta', 'texto')`; se muestran en `core/views/layout.php` como `.aviso`.
- Acciones destructivas: `data-confirmar="¿…?"` en el `<form>` (lo gestiona `app.js`) **y** botón `.btn-alerta`.
- Estados vacíos útiles: `<p class="vacio">…</p>` explicando qué falta y cómo agregarlo.
- Nunca reveles datos personales en pantallas públicas (ver la skill `ciberseguridad-web-comunitaria`).

## Formularios
Se definen con un arreglo de campos y se dibujan con el parcial `core/views/crud/_campos.php` (reutilízalo; no escribas `<input>` a mano salvo casos únicos como `file`).
- Campo: `['etiqueta'=>…, 'tipo'=>'text|textarea|select|tel|email|number|date|password', 'requerido'=>true, 'max'=>…, 'ayuda'=>…, 'autocomplete'=>…]`.
- Etiqueta **siempre visible** (`<label for>`); el *placeholder* no sustituye a la etiqueta. El parcial ya añade `aria-describedby`, `aria-invalid` y el texto "(obligatorio)" para lectores de pantalla.
- Validación en el servidor con `Validador::validar()`; los errores se muestran junto al campo (`.error-texto` con icono).
- Pares cortos en 2 columnas en escritorio: `<div class="campos-2">…</div>`; campos largos ocupan todo el ancho solos. Agrupa con `<fieldset class="grupo-campos"><legend>`.
- Contraseñas: `type=password` (el botón Ver/Ocultar lo añade `app.js`).
- Botón principal a ancho completo solo en tarjetas centradas (`.btn-bloque`).

## Navegación y mejora progresiva
- Los enlaces y formularios son normales; `assets/js/navegacion.js` los intercepta para cambiar de pantalla **sin recarga**.
- Un enlace que devuelve un **archivo** (PDF, zip, csv, imagen completa) debe llevar `data-sin-boost`.
- El JS de tu pantalla se reinicializa escuchando `document.addEventListener('pagina:cargada', …)` (el `<body>` se reemplaza; no uses `DOMContentLoaded` para cosas dinámicas ni guardes referencias a nodos viejos). Usa delegación de eventos en `document`.
- Los `<script>` viven en `<head>` (en `layout.php`), nunca en el `<body>`.
- El foco pasa a `<main id="contenido">` y `#anuncio` anuncia el título: no los quites del layout.
- Menú móvil con checkbox (`#menu-toggle`) y submenú "Comunidad" en CSS puro: no los conviertas en dependientes de JS.

## Sistema de diseño (todo en `assets/css/main.css`)
- **Paleta oficial**: azul `#1B3B6F` (`--azul`), verde `#2D6A4F` (`--verde`), fondo `#F8F9FA`, texto `#212529`, coral `#E07A5F` (`--coral`, para alertas). Hay tonos derivados (`--azul-50`, `--verde-50`, `--coral-50`…): úsalos antes de inventar colores. **No cambies la paleta oficial.**
- **Componentes** (reutiliza, no dupliques): `.btn` + `.btn-secundario` `.btn-claro` `.btn-alerta` `.btn-texto` `.btn-bloque`; `.aviso` + `-exito -error -info -alerta`; `.tarjeta` (+ `--ok --info --alerta` para la franja de color) con `.insignia`; `.ficha` + `.datos`; `.tabla-responsive` (usa `data-label` en cada `<td>`); `.cifra`, `.acceso`, `.panel-datos`, `.barras` (con `<progress>`), `.galeria`, `.paginacion`, `.vacio`, `.migas`.
- **Iconos**: `<?= icono('nombre') ?>` (sprite `assets/img/iconos.svg`). Para añadir uno, agrega un `<symbol>` al sprite. Decorativos: ya llevan `aria-hidden`.
- Escalas: espaciado/radios/sombras con variables `--r`, `--sombra-1/2/3`; títulos con `clamp()`.
- Listados y fichas CRUD salen de `core/views/crud/` (`index`, `ver`, `form`): personalízalos por módulo creando `features/<modulo>/views/<index|ver|form>.php`.

## Rendimiento (datos móviles)
- Imágenes con `loading="lazy"`, miniaturas (`ArchivoService`), videos con `preload="none"`.
- Nada de recursos remotos. Respeta `prefers-reduced-motion` y Save-Data (ya contemplados en `navegacion.js` y `main.css`).
- La regla `@view-transition` está dentro de `@media (scripting: enabled)` a propósito: con JavaScript desactivado Chromium bloquea los clics durante la transición entre documentos. No la saques de ahí.
- Las páginas se cachean con `Cache-Control` correcto; no añadas `no-store` sin motivo.

## Accesibilidad (WCAG AA) — pares de color ya verificados
Texto/fondo 14,6:1 · gris `#5a636b`/blanco 6,1:1 · blanco/azul 11:1 · blanco/verde 6,4:1 · texto oscuro/coral 5,2:1 · error `#8f2f1d`/blanco 8,1:1 · placeholder `#66707c`/blanco 5,0:1 · borde de campo `#8793a5`/blanco 3,1:1.
Si introduces un color nuevo, **calcula el contraste** antes de usarlo.
Además: un solo `<h1>` por pantalla, jerarquía de encabezados sin saltos, `aria-current="page"` en el enlace activo, anillo de foco visible (`:focus-visible`), enlace "Saltar al contenido".

## Antes de dar una pantalla por terminada
- [ ] Se ve bien a **375, 768 y 1366 px**; sin scroll horizontal.
- [ ] Todo lo interactivo mide ≥ 48 px.
- [ ] Funciona con **JavaScript desactivado**.
- [ ] Contrastes AA; foco visible; se puede usar solo con teclado (Tab/Enter/Esc).
- [ ] Cero errores en la consola del navegador (si hay CSP violado, está mal hecho).
- [ ] Mensajes en español claro, con la acción a seguir.
- [ ] Los enlaces a archivos tienen `data-sin-boost`; el JS nuevo escucha `pagina:cargada`.

**Cómo verificar**: sirve el sitio (`/usr/bin/php8.3 -S 0.0.0.0:8080` con MariaDB activo), abre Playwright con `viewport` 375/768/1366, mide `getBoundingClientRect().height >= 48` en `a.btn, button, input, select`, compara `document.documentElement.scrollWidth` con `clientWidth`, y repite con `javaScriptEnabled: false`. Nota: `page.waitForFunction` no funciona (el CSP bloquea `eval`); sondea con `page.evaluate`.
