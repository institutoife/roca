(function () {
    'use strict';

    var modal = document.getElementById('descarga-individual-modal');
    if (!modal) return;

    var opener = null;
    document.querySelectorAll('[data-abrir-descarga]').forEach(function (button) {
        button.addEventListener('click', function () {
            opener = button;
            if (!modal.open) modal.showModal();
        });
    });

    modal.querySelectorAll('[data-cerrar-descarga]').forEach(function (button) {
        button.addEventListener('click', function () { modal.close(); });
    });

    modal.addEventListener('click', function (event) {
        if (event.target !== modal) return;
        var rect = modal.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right ||
            event.clientY < rect.top || event.clientY > rect.bottom) {
            modal.close();
        }
    });

    modal.addEventListener('close', function () {
        if (opener) opener.focus();
    });

    // Mantener visible el selector si el servidor rechazó una selección anterior.
    if (modal.dataset.open === 'true') modal.showModal();
})();
