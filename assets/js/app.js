/* Mejoras opcionales: el sitio funciona completo sin JavaScript. */
(function () {
    'use strict';

    // Confirmación antes de acciones destructivas + protección contra doble envío.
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

    // Escape cierra el menú móvil.
    var menu = document.getElementById('menu-toggle');
    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape' && menu && menu.checked) {
            menu.checked = false;
        }
    });
})();
