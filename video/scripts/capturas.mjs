// Recorre el sitio de DEMOSTRACIÓN (scripts/preparar_demo.sh) con cada perfil y guarda:
//   public/capturas/<plano>.png  → captura de página completa (1280 px de ancho a escala 1,5)
//   public/capturas/cajas.json   → posición de cada elemento que el video resalta
// Uso: node scripts/capturas.mjs
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';

const VIDEO = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const RAIZ = path.dirname(VIDEO);
const SALIDA = path.join(VIDEO, 'public/capturas');
const BASE = 'http://127.0.0.1:8001/index.php';
const CLAVE = 'Ejemplo-2026';
const ANCHO = 1280, ALTO = 720, ESCALA = 1.5;

const chrome = path.join(VIDEO, 'node_modules/.remotion/chrome-headless-shell');
const exe = fs.readdirSync(chrome).map((v) => path.join(chrome, v, 'linux64/chrome-headless-shell-linux64/chrome-headless-shell')).find(fs.existsSync);
fs.mkdirSync(SALIDA, {recursive: true});

const url = (r, extra = '') => `${BASE}?r=${r}${extra}`;
const browser = await puppeteer.launch({executablePath: exe, args: ['--no-sandbox']});
const cajas = {};

async function nuevaPagina(correo) {
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport({width: ANCHO, height: ALTO, deviceScaleFactor: ESCALA});
    page.on('dialog', (d) => d.accept());
    if (correo) {
        await ir(page, 'auth/login');
        await page.type('#identificador', correo);
        await page.type('#clave', CLAVE);
        await enviar(page, 'form.formulario button[type=submit]');
    }
    return page;
}

async function ir(page, r, extra = '') {
    await page.goto(url(r, extra), {waitUntil: 'networkidle0'});
}

/** Pulsa un botón de envío y espera a que la página nueva (con o sin recarga) termine de cargar. */
async function enviar(page, selector) {
    const antes = page.url();
    await page.click(selector);
    await page.waitForFunction((u) => location.href !== u, {timeout: 15000}, antes).catch(() => {});
    await page.waitForNetworkIdle({idleTime: 500});
    await new Promise((r) => setTimeout(r, 300));
}

/** Elige la opción de un <select> por su texto visible. */
async function elegir(page, selector, texto) {
    await page.$eval(selector, (s, t) => {
        const o = [...s.options].find((x) => x.text.includes(t));
        s.value = o.value;
        s.dispatchEvent(new Event('change', {bubbles: true}));
    }, texto);
}

/**
 * Guarda la captura completa y la caja (x, y, ancho, alto en px CSS de la página) de cada elemento.
 * Cada caja es un selector CSS o [selector, texto que debe contener]; con un tercer valor "todos" une todas las coincidencias.
 */
async function capturar(page, id, defCajas = {}) {
    await page.evaluate(() => {
        document.activeElement?.blur();
        window.scrollTo(0, 0);
    });
    await new Promise((r) => setTimeout(r, 250));
    const medidas = await page.evaluate((def) => {
        const out = {};
        for (const [clave, d] of Object.entries(def)) {
            const [sel, texto, todos] = Array.isArray(d) ? d : [d];
            let els = [...document.querySelectorAll(sel)].filter((e) => !texto || e.textContent.includes(texto));
            els = els.filter((e) => e.getClientRects().length > 0);
            if (!els.length) { out[clave] = null; continue; }
            if (!todos) els = [els[0]];
            const rs = els.map((e) => e.getBoundingClientRect());
            const x1 = Math.min(...rs.map((r) => r.left)), y1 = Math.min(...rs.map((r) => r.top));
            const x2 = Math.max(...rs.map((r) => r.right)), y2 = Math.max(...rs.map((r) => r.bottom));
            out[clave] = [x1 + scrollX, y1 + scrollY, x2 - x1, y2 - y1].map((n) => Math.round(n));
        }
        return {cajas: out, alto: document.documentElement.scrollHeight};
    }, defCajas);
    for (const [k, v] of Object.entries(medidas.cajas)) {
        if (!v) throw new Error(`Plano "${id}": no se encontró el elemento "${k}"`);
    }
    await page.screenshot({path: path.join(SALIDA, `${id}.png`), fullPage: true});
    const ruta = new URL(page.url()).searchParams.get('r') || 'inicio/index';
    cajas[id] = {ancho: ANCHO, alto: medidas.alto, ruta, cajas: medidas.cajas};
    console.log(`  ✓ ${id}`);
}

/** PDF mínimo válido de una página con un título (para los documentos de ejemplo). */
function pdf(titulo) {
    const txt = titulo.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[()\\]/g, '');
    const stream = `BT /F1 20 Tf 60 760 Td (${txt}) Tj ET BT /F1 12 Tf 60 730 Td (Documento de ejemplo - datos ficticios) Tj ET`;
    const objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        `<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`,
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    let s = '%PDF-1.4\n';
    const offs = objs.map((o, i) => { const off = s.length; s += `${i + 1} 0 obj\n${o}\nendobj\n`; return off; });
    const xref = s.length;
    s += `xref\n0 ${objs.length + 1}\n0000000000 65535 f \n` + offs.map((o) => `${String(o).padStart(10, '0')} 00000 n \n`).join('');
    s += `trailer\n<< /Size ${objs.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF\n`;
    return s;
}

// ---- 1. Contenido de ejemplo que se carga desde el propio sitio ---------------------------------
console.log('Cargando documentos, fotos y un respaldo de ejemplo...');
const tmp = path.join(VIDEO, '.demo/archivos');
fs.mkdirSync(tmp, {recursive: true});
const vocero = await nuevaPagina('vocero@ejemplo.test');

const documentos = [
    ['Informe de gestión del consejo comunal 2025', 'Informe', 'Resumen de obras y actividades del año.', true],
    ['Acta de asamblea de ciudadanos – octubre 2026', 'Acta', 'Acuerdos sobre el mantenimiento de las áreas verdes.', true],
    ['Listado de familias del plan de gas', 'Otro', 'Uso interno de los voceros y vecinos registrados.', false],
    ['Comunicado sobre el servicio de agua', 'Comunicado', 'Horarios de distribución por sector.', true],
];
for (const [titulo, tipo, desc, publico] of documentos) {
    const archivo = path.join(tmp, titulo.replace(/[^a-z0-9]+/gi, '_') + '.pdf');
    fs.writeFileSync(archivo, pdf(titulo), 'latin1');
    await ir(vocero, 'repositorio/documentoNuevo');
    await vocero.type('#campo_titulo', titulo);
    await elegir(vocero, '#campo_tipoDocumento', tipo);
    await vocero.type('#campo_descripcion', desc);
    await (await vocero.$('#archivo')).uploadFile(archivo);
    if (!publico) await vocero.click('#publico');
    await enviar(vocero, 'form.formulario button[type=submit]');
}

const fotos = [
    ['origenes-1200.jpg', 'Los primeros años', 'Vista de la urbanización en sus inicios.'],
    ['adjudicaciones-1200.jpg', 'Entrega de viviendas', 'Jornada de adjudicación a las primeras familias.'],
    ['urbanizacion-800.jpg', 'La urbanización hoy', 'Edificios y áreas comunes.'],
];
for (const [archivo, titulo, desc] of fotos) {
    await ir(vocero, 'repositorio/multimediaNuevo');
    await vocero.type('#campo_titulo', titulo);
    await vocero.type('#campo_descripcion', desc);
    await (await vocero.$('#archivo')).uploadFile(path.join(RAIZ, 'assets/img/historia', archivo));
    await enviar(vocero, 'form.formulario button[type=submit]');
}

const admin = await nuevaPagina('admin@ejemplo.test');
await ir(admin, 'admin/respaldos');
await enviar(admin, 'form[action*="respaldoCrear"] button');

// ---- 2. Capturas como VISITANTE ------------------------------------------------------------------
console.log('Capturas como visitante...');
const visitante = await nuevaPagina(null);

await ir(visitante, 'inicio/index');
await capturar(visitante, 'inicio', {
    buscador: '.busqueda-portada',
    cifras: '.cifras',
    noticias: ['section', 'Últimas noticias'],
    registrarme: ['.cuenta--tope a', 'Registrarme'],
    menu: 'nav.menu ul',
});

await ir(visitante, 'inicio/index');
await visitante.hover('.grupo-boton');
await visitante.click('.grupo-boton');
await new Promise((r) => setTimeout(r, 400));
await visitante.screenshot({path: path.join(SALIDA, 'menu_comunidad.png')});   // solo la pantalla visible (el menú se cierra al hacer scroll)
cajas.menu_comunidad = {
    ancho: ANCHO, alto: ALTO, ruta: 'inicio/index',
    cajas: await visitante.evaluate(() => {
        const caja = (e) => { const r = e.getBoundingClientRect(); return [r.left, r.top, r.width, r.height].map(Math.round); };
        const enlaces = [...document.querySelectorAll('.submenu a')];
        const por = (t) => caja(enlaces.find((a) => a.textContent.includes(t)));
        return {comunidad: caja(document.querySelector('.grupo-boton')), submenu: caja(document.querySelector('.submenu')),
            historia: por('Historia'), infraestructura: por('Infraestructura'), organizaciones: por('Organizaciones'), emprendimientos: por('Emprendimientos')};
    }),
};
console.log('  ✓ menu_comunidad');

await ir(visitante, 'censo/estadisticas');
await capturar(visitante, 'estadisticas', {
    cifras: '.cifras',
    vivienda: ['.panel-datos', 'tipo de vivienda'],
    edades: ['.panel-datos', 'por edad'],
    aviso: ['main p', 'no se publican'],
});

await ir(visitante, 'noticias/index');
await capturar(visitante, 'noticias', {filtro: '.busqueda', comunicado: '.tarjeta--alerta', tarjetas: '.tarjetas'});

await ir(visitante, 'busqueda/index', '&q=agua');
await capturar(visitante, 'buscar', {campo: '.busqueda', resultados: ['.panel-datos', '', true]});

await ir(visitante, 'auth/registro');
await visitante.type('#campo_nombre', 'yelitza guzmán');
await visitante.type('#campo_cedula', '15432876');
await visitante.type('#campo_correo', 'yelitza@ejemplo.test');
await visitante.type('#campo_clave', 'Mi-clave-2026');
await visitante.type('#campo_clave2', 'Mi-clave-2026');
await elegir(visitante, '#campo_preguntaSeguridad', 'mascota');
await visitante.type('#campo_respuestaSeguridad', 'Firulais');
await capturar(visitante, 'registro', {
    datos: ['fieldset', 'Tus datos'], acceso: ['fieldset', 'Tu acceso'], seguridad: ['fieldset', 'Si olvidas'],
    boton: 'form.formulario button[type=submit]',
});

await ir(visitante, 'auth/login');
await visitante.type('#identificador', '10000002');
await visitante.type('#clave', 'Ejemplo-2026');
await capturar(visitante, 'login', {
    identificador: ['.campo', 'Cédula o correo'], olvide: ['.enlaces-secundarios a', 'Olvidé'], tarjeta: '.tarjeta-centrada',
});

await ir(visitante, 'auth/recuperar');
await visitante.type('#campo_cedula', '10000002');
await visitante.type('#campo_correo', 'consultor@ejemplo.test');
await enviar(visitante, 'form.formulario button[type=submit]');
await visitante.type('#respuesta', 'luna');
await capturar(visitante, 'recuperar', {pregunta: '.campo', tarjeta: '.tarjeta-centrada'});

// ---- 3. CONSULTOR ----------------------------------------------------------------------------------
console.log('Capturas como consultor...');
const consultor = await nuevaPagina('consultor@ejemplo.test');
await ir(consultor, 'auth/cuenta');
await capturar(consultor, 'cuenta', {perfil: ['.dato', 'Perfil'], usuario: '.cuenta--tope .cuenta-usuario'});

await ir(consultor, 'repositorio/index');
await capturar(consultor, 'documentos', {
    tarjetas: '.tarjetas',
    privado: ['.tarjeta', 'Solo registrados'],
    botones: ['.tarjeta .acciones', ''],
});

// ---- 4. VOCERO -------------------------------------------------------------------------------------
console.log('Capturas como vocero...');
await ir(vocero, 'noticias/index');
await capturar(vocero, 'noticias_vocero', {nuevo: ['.encabezado-pagina .btn', 'Nueva'], tarjetas: '.tarjetas'});

await ir(vocero, 'noticias/nuevo');
await vocero.type('#campo_titulo', 'Asamblea de ciudadanos este sábado');
await elegir(vocero, '#campo_tipo', 'Comunicado');
await vocero.type('#campo_contenido', 'Se convoca a todos los vecinos a la asamblea de ciudadanos este sábado a las 9:00 a. m. en la casa comunal.\n\nTemas: mantenimiento de las áreas verdes y plan de gas.');
await capturar(vocero, 'noticia_form', {
    titulo: ['.campo', 'Título'], tipo: ['.campo', 'Tipo'], contenido: ['.campo', 'Contenido'], guardar: 'form.formulario button[type=submit]',
});
await enviar(vocero, 'form.formulario button[type=submit]');
await capturar(vocero, 'noticia_guardada', {
    aviso: '.aviso', editar: ['.ficha-cabecera .btn', 'Editar'], eliminar: ['.ficha-cabecera .btn', 'Eliminar'], ficha: '.ficha',
});

await ir(vocero, 'infraestructura/index');
await capturar(vocero, 'infraestructura', {nuevo: ['.encabezado-pagina .btn', 'Nueva'], tarjetas: '.tarjetas'});

await ir(vocero, 'historia/index');
await capturar(vocero, 'historia', {editar: '.acciones-menores', seccion: '.relato-seccion', nueva: ['.encabezado-pagina .btn', '']});

await ir(vocero, 'emprendimientos/nuevo');
await capturar(vocero, 'emprendimiento_form', {contacto: ['.campo', 'Teléfono de contacto']});

await ir(vocero, 'censo/index');
await capturar(vocero, 'censo', {
    menu: ['nav.menu a', 'Censo'],
    nueva: ['.encabezado-pagina .btn', 'Nueva familia'],
    buscar: '.busqueda',
    exportar: ['.encabezado-pagina .btn-claro', '', true],
    tarjetas: '.tarjetas',
});

await ir(vocero, 'censo/nuevo');
await vocero.type('#campo_nombreFamilia', 'familia guzmán rojas');
await elegir(vocero, '#campo_tipoVivienda', 'Edificio');
await vocero.type('#campo_edificio', '14');
await vocero.type('#campo_apartamento', '2-c');
await vocero.$eval('#campo_cantidadMiembros', (e) => { e.value = ''; });
await vocero.type('#campo_cantidadMiembros', '4');
await vocero.type('#campo_telefonoContacto', '04241234567');
await elegir(vocero, '#campo_situacionDocumental', 'en proceso');
await capturar(vocero, 'censo_form', {
    nombre: ['.campo', 'Nombre de la familia'],
    vivienda: ['.campo', 'Tipo de vivienda'],
    edificio: ['.campo', 'N.º de edificio'],
    apartamento: ['.campo', 'Apartamento o módulo'],
    miembros: ['.campo', 'Cantidad de miembros'],
    documento: ['.campo', 'Documento de propiedad'],
    guardar: 'form.formulario button[type=submit]',
});
await enviar(vocero, 'form.formulario button[type=submit]');
const personas = [
    ['luis guzmán', '12876543', '1978-04-12', 'Masculino', 'Jefe(a) de familia'],
    ['marta rojas', '14321987', '1981-09-03', 'Femenino', 'Cónyuge'],
];
for (const [nombre, cedula, nac, sexo, parentesco] of personas) {
    await vocero.click('a[href*="personaNueva"]');
    await vocero.waitForSelector('#campo_nombre');
    await vocero.waitForNetworkIdle({idleTime: 300});
    await vocero.type('#campo_nombre', nombre);
    await vocero.type('#campo_cedula', cedula);
    await vocero.$eval('#campo_fechaNacimiento', (e, v) => { e.value = v; }, nac);
    await elegir(vocero, '#campo_sexo', sexo);
    await elegir(vocero, '#campo_parentesco', parentesco);
    if (nombre.startsWith('marta')) {
        await capturar(vocero, 'persona_form', {nombre: ['.campo', 'Nombre y apellido'], guardar: 'form.formulario button[type=submit]'});
    }
    await enviar(vocero, 'form.formulario button[type=submit]');
}
await capturar(vocero, 'censo_familia', {
    agregar: ['.btn', 'Agregar persona'], aviso: '.aviso-alerta', tabla: 'table', personas: ['section.ficha', 'Personas'],
});

await ir(vocero, 'repositorio/documentoNuevo');
await vocero.type('#campo_titulo', 'Acta de asamblea – diciembre 2026');
await capturar(vocero, 'documento_form', {publico: '.campo-casilla', archivo: ['.campo', 'Archivo']});

await ir(vocero, 'repositorio/multimediaNuevo');
await capturar(vocero, 'multimedia_form', {ayuda: '#ayuda_archivo', archivo: ['.campo', 'Foto o video']});

await ir(visitante, 'repositorio/galeria');
await capturar(visitante, 'galeria', {galeria: '.galeria'});

// ---- 5. ADMINISTRADOR ------------------------------------------------------------------------------
console.log('Capturas como administrador...');
await ir(admin, 'admin/index');
await capturar(admin, 'admin', {menu: ['nav.menu a', 'Administración'], accesos: '.accesos', cifras: '.cifras'});

await ir(admin, 'admin/usuarios');
await capturar(admin, 'usuarios', {
    perfil: ['.tarjeta', 'Marisol'],
    cambiar: ['.tarjeta', 'Marisol'],
    desactivar: ['.tarjeta button', 'Desactivar'],
    restablecer: ['.tarjeta button', 'Restablecer'],
});
// Las cajas de "cambiar" se afinan al selector de perfil de la tarjeta de la vocera
cajas.usuarios.cajas.cambiar = await admin.evaluate(() => {
    const t = [...document.querySelectorAll('.tarjeta')].find((e) => e.textContent.includes('Marisol'));
    const r = t.querySelector('.formulario-en-linea').getBoundingClientRect();
    return [r.left + scrollX, r.top + scrollY, r.width, r.height].map(Math.round);
});

await ir(admin, 'admin/respaldos');
await capturar(admin, 'respaldos', {
    texto: ['main p', 'Cada respaldo'], crear: ['button', 'Crear respaldo'], descargar: ['td .btn', 'Descargar'],
    recomendacion: '.aviso-info', tabla: 'table',
});

await ir(admin, 'admin/bitacora');
await capturar(admin, 'bitacora', {tabla: 'table', buscar: '.busqueda'});

fs.writeFileSync(path.join(SALIDA, 'cajas.json'), JSON.stringify(cajas, null, 1));
await browser.close();
console.log(`Listo: ${Object.keys(cajas).length} capturas en public/capturas/`);
