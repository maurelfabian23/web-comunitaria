/*
 * Navegación sin recarga (mejora progresiva).
 *
 * Intercepta clics en enlaces y envíos de formularios del mismo origen, pide la página con fetch
 * y cambia solo el contenido del <body>. Si algo falla o el navegador no la soporta, se vuelve a
 * la navegación normal: el sitio funciona igual sin este archivo.
 *
 * Seguridad: solo mismo origen; el HTML lo entrega nuestro propio servidor y DOMParser no ejecuta
 * sus scripts. No se usa eval ni se inserta HTML de terceros.
 */
(function () {
    'use strict';

    if (!window.fetch || !window.DOMParser || !window.AbortController || !window.URL ||
        !window.history || !history.pushState || !window.FormData) { return; }

    var ORIGEN = location.origin;
    var TIEMPO_MAX_GET = 15000;       // ms; los POST (subidas) no tienen límite, como un formulario normal
    var RETRASO_INDICADOR = 150;      // ms; evita parpadeos en conexiones rápidas

    var controlador = null;           // petición en curso (para cancelarla si el usuario cambia de idea)
    var enviandoPost = false;         // mientras se guarda un formulario se ignoran otros clics
    var temporizadorCarga = null;
    var rutaActual = location.pathname + location.search;

    try { history.scrollRestoration = 'manual'; } catch (e) { /* navegadores antiguos */ }

    // ---- Utilidades -----------------------------------------------------------------------------

    function movimientoReducido() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function ahorroDeDatos() {
        return !!(navigator.connection && navigator.connection.saveData);
    }

    function guardarScroll() {
        var estado = history.state && typeof history.state === 'object' ? history.state : {};
        estado.y = window.pageYOffset;
        history.replaceState(estado, '');
    }

    function indicarCarga(activo) {
        window.clearTimeout(temporizadorCarga);
        var raiz = document.documentElement;
        var principal = document.getElementById('contenido');
        if (activo) {
            temporizadorCarga = window.setTimeout(function () {
                raiz.classList.add('cargando');
                if (principal) { principal.setAttribute('aria-busy', 'true'); }
            }, RETRASO_INDICADOR);
        } else {
            raiz.classList.remove('cargando');
            if (principal) { principal.removeAttribute('aria-busy'); }
        }
    }

    function recursos(doc) {
        var lista = [];
        Array.prototype.forEach.call(doc.querySelectorAll('link[rel="stylesheet"]'), function (n) { lista.push(n.getAttribute('href')); });
        Array.prototype.forEach.call(doc.querySelectorAll('script[src]'), function (n) { lista.push(n.getAttribute('src')); });
        return lista.sort().join('|');
    }

    /** Navegación normal del navegador (salida de emergencia). */
    function salirDuro(destino, op) {
        indicarCarga(false);
        enviandoPost = false;
        // Un POST ya pudo ejecutarse en el servidor: nunca se reenvía; se recarga la pantalla actual.
        window.location.assign(op && op.metodo === 'POST' ? window.location.href : destino);
    }

    // ---- Qué se intercepta ------------------------------------------------------------------------

    function enlaceElegible(a, evento) {
        if (evento.defaultPrevented || evento.button !== 0 ||
            evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) { return false; }
        if (!a.hasAttribute('href') || a.hasAttribute('download') || a.hasAttribute('data-sin-boost')) { return false; }
        if (a.target && a.target !== '_self') { return false; }
        if ((a.getAttribute('rel') || '').indexOf('external') !== -1) { return false; }
        if (a.protocol !== 'http:' && a.protocol !== 'https:') { return false; }
        if (a.origin !== ORIGEN) { return false; }
        // Ancla dentro de la misma página: lo resuelve el navegador.
        if (a.hash && a.pathname === location.pathname && a.search === location.search) { return false; }
        return true;
    }

    document.addEventListener('click', function (evento) {
        var a = evento.target && evento.target.closest ? evento.target.closest('a[href]') : null;
        if (!a || !enlaceElegible(a, evento)) { return; }
        evento.preventDefault();
        if (enviandoPost) { return; }
        navegar(a.href, { metodo: 'GET' });
    });

    document.addEventListener('submit', function (evento) {
        var form = evento.target;
        // app.js (confirmación / doble envío) ya corrió: si canceló, no hacemos nada.
        if (!(form instanceof HTMLFormElement) || evento.defaultPrevented) { return; }
        if (form.hasAttribute('data-sin-boost') || (form.target && form.target !== '_self')) { return; }

        var submitter = evento.submitter || null;
        var accion = new URL((submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || location.href, location.href);
        if (accion.origin !== ORIGEN) { return; }

        var metodo = String((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'GET').toUpperCase();
        if (metodo !== 'GET' && metodo !== 'POST') { return; }

        var datos;
        try { datos = submitter ? new FormData(form, submitter) : new FormData(form); }
        catch (e) { datos = new FormData(form); }

        evento.preventDefault();
        if (enviandoPost) { return; }

        if (metodo === 'GET') {
            var destino = new URL(accion.href);
            destino.search = new URLSearchParams(datos).toString();   // igual que hace el navegador
            navegar(destino.href, { metodo: 'GET' });
        } else {
            navegar(accion.href, { metodo: 'POST', cuerpo: datos });
        }
    });

    // ---- Navegación -----------------------------------------------------------------------------------

    function navegar(url, op, desdeHistorial, scrollY) {
        op = op || {};
        if (!desdeHistorial) { guardarScroll(); }

        if (controlador) { controlador.abort(); }
        var mia = new AbortController();
        controlador = mia;
        enviandoPost = op.metodo === 'POST';
        indicarCarga(true);

        var limite = op.metodo === 'POST' ? 0 : window.setTimeout(function () { mia.abort(); }, TIEMPO_MAX_GET);
        var opciones = {
            method: op.metodo || 'GET',
            credentials: 'same-origin',
            redirect: 'follow',
            headers: { 'X-Navegacion': '1', 'Accept': 'text/html,application/xhtml+xml' },
            signal: mia.signal
        };
        if (op.cuerpo) { opciones.body = op.cuerpo; }

        fetch(url, opciones).then(function (resp) {
            var tipo = resp.headers.get('Content-Type') || '';
            var origenFinal = new URL(resp.url, location.href).origin;
            // Archivos (PDF, zip, csv…), errores 5xx o redirecciones a otro sitio: navegación normal.
            // Se corta la descarga aquí para no bajar el archivo dos veces.
            if (tipo.indexOf('text/html') === -1 || origenFinal !== ORIGEN || (resp.status >= 500 && op.metodo !== 'POST')) {
                mia.abort();
                return null;
            }
            return resp.text().then(function (html) { return { resp: resp, html: html }; });
        }).then(function (r) {
            window.clearTimeout(limite);
            if (mia !== controlador) { return; }          // el usuario ya pidió otra cosa
            if (!r) { return salirDuro(url, op); }
            aplicar(r.resp, r.html, url, op, !!desdeHistorial, scrollY);
        }).catch(function (error) {
            window.clearTimeout(limite);
            if (mia !== controlador) { return; }          // cancelada a propósito por una navegación más reciente
            if (error && error.name === 'AbortError' && !(op.metodo === 'GET')) { return; }
            salirDuro(url, op);
        });
    }

    function aplicar(resp, html, urlPedida, op, desdeHistorial, scrollY) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var urlFinal = new URL(resp.url || urlPedida, location.href);

        // Despliegue nuevo (CSS/JS con otra versión) o página sin nuestro diseño: recarga completa.
        if (!doc.body || recursos(doc) !== recursos(document)) {
            return salirDuro(op.metodo === 'POST' && !resp.redirected ? location.href : urlFinal.href, op);
        }

        var hacerCambio = function () { intercambiar(doc); };
        var terminar = function () {
            actualizarHistorial(urlFinal, resp, op, desdeHistorial);
            posicionar(urlFinal, desdeHistorial, scrollY);
            enfocarYAnunciar();
            enviandoPost = false;
            indicarCarga(false);
            document.dispatchEvent(new CustomEvent('pagina:cargada', { detail: { url: urlFinal.href } }));
        };

        var conTransicion = document.startViewTransition && !movimientoReducido() && !ahorroDeDatos();
        if (conTransicion) {
            var transicion = document.startViewTransition(hacerCambio);
            transicion.updateCallbackDone.then(terminar, function () { salirDuro(urlFinal.href, op); });
        } else {
            hacerCambio();
            terminar();
        }
    }

    /** Reemplaza el contenido del <body> conservando el aviso para lectores de pantalla (#anuncio). */
    function intercambiar(doc) {
        var anuncio = document.getElementById('anuncio');
        document.title = doc.title;

        Array.prototype.slice.call(document.body.childNodes).forEach(function (nodo) {
            if (nodo !== anuncio) { document.body.removeChild(nodo); }
        });
        Array.prototype.slice.call(doc.body.childNodes).forEach(function (nodo) {
            if (nodo.id === 'anuncio') { return; }
            document.body.appendChild(document.adoptNode(nodo));
        });
    }

    function actualizarHistorial(urlFinal, resp, op, desdeHistorial) {
        if (!desdeHistorial) {
            var nueva = urlFinal.pathname + urlFinal.search + urlFinal.hash;
            var esPostSinRedireccion = op.metodo === 'POST' && !resp.redirected;
            if (esPostSinRedireccion) {
                // Errores de validación: se queda la URL del formulario (recargar no debe dar 405).
            } else if (urlFinal.pathname + urlFinal.search === location.pathname + location.search) {
                history.replaceState({ y: 0 }, '', nueva);
            } else {
                history.pushState({ y: 0 }, '', nueva);
            }
        }
        rutaActual = location.pathname + location.search;
    }

    function posicionar(urlFinal, desdeHistorial, scrollY) {
        if (desdeHistorial) {
            window.scrollTo(0, scrollY || 0);
        } else if (urlFinal.hash && document.getElementById(decodeURIComponent(urlFinal.hash.slice(1)))) {
            document.getElementById(decodeURIComponent(urlFinal.hash.slice(1))).scrollIntoView();
        } else {
            window.scrollTo(0, 0);
        }
    }

    function enfocarYAnunciar() {
        var principal = document.getElementById('contenido');
        if (principal) { principal.focus({ preventScroll: true }); }
        var anuncio = document.getElementById('anuncio');
        if (anuncio) {
            anuncio.textContent = '';
            window.setTimeout(function () { anuncio.textContent = document.title; }, 60);
        }
    }

    // Botones Atrás / Adelante.
    window.addEventListener('popstate', function (evento) {
        // Un cambio de #ancla dentro de la misma página lo resuelve el navegador.
        if (location.pathname + location.search === rutaActual) { return; }
        navegar(location.href, { metodo: 'GET' }, true, evento.state && evento.state.y);
    });

    // Si la página vuelve desde la caché de "atrás/adelante", nunca debe quedar la barra de carga encendida.
    window.addEventListener('pageshow', function () { indicarCarga(false); enviandoPost = false; });
})();
