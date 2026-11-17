/* Mejoras opcionales: el sitio funciona completo sin JavaScript. */
(function () {
    'use strict';

    // Confirmación antes de acciones destructivas + protección contra doble envío.
    // Va delegado en document y se registra ANTES que navegacion.js, así que corre primero.
    document.addEventListener('submit', function (evento) {
        var form = evento.target;
        if (!(form instanceof HTMLFormElement)) { return; }

        var mensaje = form.getAttribute('data-confirmar');
        if (mensaje && !window.confirm(mensaje)) {
            evento.preventDefault();
            return;
        }
        if (form.dataset.enviando === '1') {
            evento.preventDefault();
            return;
        }
        form.dataset.enviando = '1';
        window.setTimeout(function () { form.dataset.enviando = '0'; }, 8000);
    });

    // Escape cierra el menú móvil (se busca el checkbox en cada pulsación: el <body> se reemplaza al navegar).
    document.addEventListener('keydown', function (evento) {
        var menu = document.getElementById('menu-toggle');
        if (evento.key === 'Escape' && menu && menu.checked) {
            menu.checked = false;
        }
    });

    // Formato de campos mientras se escribe (el servidor repite las mismas reglas: core/Formato.php).
    // Delegado en document porque el <body> se reemplaza al navegar sin recargar.
    var PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'e'];
    function capitalizar(texto, minusculas) {
        if (minusculas) { texto = texto.toLowerCase(); }
        texto = texto.replace(/(^|[ '\-])(\S)/g, function (_, antes, letra) { return antes + letra.toUpperCase(); });
        return texto.split(' ').map(function (p, i) {
            return i > 0 && PARTICULAS.indexOf(p.toLowerCase()) !== -1 ? p.toLowerCase() : p;
        }).join(' ');
    }
    function soloPermitido(campo, regla) {
        var limpio = campo.value.replace(regla, '');
        if (limpio !== campo.value) {
            var pos = campo.selectionStart;
            campo.value = limpio;
            try { campo.setSelectionRange(pos - 1, pos - 1); } catch (e) { /* algunos tipos no lo permiten */ }
        }
    }
    document.addEventListener('input', function (evento) {
        var campo = evento.target;
        if (!(campo instanceof HTMLInputElement) || !campo.dataset.formato) { return; }
        switch (campo.dataset.formato) {
            case 'cedula':   soloPermitido(campo, /\D/g); break;
            case 'telefono': soloPermitido(campo, /[^0-9+ ()\-]/g); break;
            case 'nombre':   soloPermitido(campo, /[^A-Za-zÀ-ÖØ-öø-ÿ' \-]/g); break;
            case 'correo':   soloPermitido(campo, /\s/g); break;
        }
    });
    document.addEventListener('focusout', function (evento) {
        var campo = evento.target;
        if (!(campo instanceof HTMLInputElement) || !campo.dataset.formato) { return; }
        var v = campo.value.replace(/\s+/g, ' ').trim();
        switch (campo.dataset.formato) {
            case 'nombre': v = capitalizar(v, true); break;
            case 'titulo': v = capitalizar(v, false); break;
            case 'correo': v = v.toLowerCase(); break;
            case 'codigo': v = v.length <= 6 ? v.toUpperCase() : capitalizar(v, false); break;
        }
        campo.value = v;
    });

    // Botón "Ver / Ocultar" en los campos de clave (sin JS el campo funciona igual).
    function iniciarClaves(raiz) {
        Array.prototype.forEach.call(raiz.querySelectorAll('input[type="password"]'), function (campo) {
            if (campo.parentNode.classList.contains('entrada-clave')) { return; }

            var envoltura = document.createElement('div');
            envoltura.className = 'entrada-clave';
            campo.parentNode.insertBefore(envoltura, campo);
            envoltura.appendChild(campo);

            var boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'btn-ojo';
            boton.textContent = 'Ver';
            boton.setAttribute('aria-label', 'Mostrar la clave');
            boton.addEventListener('click', function () {
                var visible = campo.type === 'text';
                campo.type = visible ? 'password' : 'text';
                boton.textContent = visible ? 'Ver' : 'Ocultar';
                boton.setAttribute('aria-label', visible ? 'Mostrar la clave' : 'Ocultar la clave');
            });
            envoltura.appendChild(boton);
        });
    }

    iniciarClaves(document);
    // navegacion.js avisa cuando cambia el contenido de la página.
    document.addEventListener('pagina:cargada', function () { iniciarClaves(document); });
})();
