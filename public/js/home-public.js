(function () {
    'use strict';
    var page = document.body;
    if (!page.classList.contains('home-page')) return;
    page.classList.add('js-enabled');

    var mode = document.querySelector('[data-night]');
    function applyTheme(dark) {
        page.classList.toggle('night-mode', dark);
        document.documentElement.dataset.homeTheme = dark ? 'dark' : 'light';
        if (mode) {
            mode.setAttribute('aria-pressed', String(dark));
            mode.setAttribute('aria-label', dark ? 'Activar modo claro' : 'Activar modo oscuro');
            mode.title = dark ? 'Activar modo claro' : 'Activar modo oscuro';
        }
    }
    var dark = document.documentElement.dataset.homeTheme === 'dark';
    try { dark = localStorage.getItem('himnoNightMode') === '1'; } catch (error) {}
    applyTheme(dark);
    if (mode) mode.addEventListener('click', function () {
        var next = !page.classList.contains('night-mode');
        applyTheme(next);
        try { localStorage.setItem('himnoNightMode', next ? '1' : '0'); } catch (error) {}
    });
    window.addEventListener('storage', function (event) {
        if (event.key === 'himnoNightMode') applyTheme(event.newValue === '1');
    });

    var toggle = document.querySelector('[data-menu-toggle]');
    var menu = document.getElementById('home-navigation');
    function setMenu(open) {
        if (!toggle || !menu) return;
        menu.dataset.open = String(open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    }
    if (toggle && menu) {
        setMenu(false);
        toggle.addEventListener('click', function () { setMenu(menu.dataset.open !== 'true'); });
        menu.addEventListener('click', function (event) {
            if (event.target.closest('a')) setMenu(false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.dataset.open === 'true') {
                setMenu(false);
                toggle.focus();
            }
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('.home-header')) setMenu(false);
        });
    }

    var search = document.querySelector('[data-hermano-search]');
    var select = document.getElementById('descarga-publica-hermano');
    var field = document.querySelector('[data-hermano-search-field]');
    var status = document.querySelector('[data-hermano-search-status]');
    if (search && select && field) {
        var options = Array.from(select.options).slice(1).map(function (option) {
            return { value: option.value, text: option.textContent.trim() };
        });
        function normalize(value) { return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es'); }
        search.addEventListener('input', function () {
            var selected = select.value;
            var term = normalize(search.value.trim());
            var matches = options.filter(function (option) { return normalize(option.text).includes(term); });
            select.replaceChildren(new Option('Seleccione un hermano', ''));
            matches.forEach(function (option) { select.add(new Option(option.text, option.value)); });
            select.value = matches.some(function (option) { return option.value === selected; }) ? selected : '';
            if (status) status.textContent = matches.length ? matches.length + ' participante(s) disponible(s).' : 'No hay coincidencias. Pruebe con otro nombre.';
        });
        field.hidden = false;
    }
})();
