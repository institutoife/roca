const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function page({ stored = '0', storageFails = false } = {}) {
  function element() {
    return { attributes: {}, dataset: {}, events: {}, hidden: true,
      setAttribute(key, value) { this.attributes[key] = value; },
      addEventListener(name, fn) { this.events[name] = fn; },
      focus() { this.focused = true; } };
  }
  const classes = new Set(['home-page']);
  const body = { classList: {
    contains: (name) => classes.has(name), add: (name) => classes.add(name),
    toggle(name, enabled) { if (enabled) classes.add(name); else classes.delete(name); }
  } };
  const mode = element(), toggle = element(), menu = element(), search = element(), field = element(), status = element();
  const select = { value: '2', options: [
    { value: '', textContent: 'Seleccione un hermano' }, { value: '2', textContent: 'Álvaro Pérez' },
    { value: '3', textContent: 'María López' }, { value: '4', textContent: 'José Flores' }
  ], replaceChildren(option) { this.options = [option]; }, add(option) { this.options.push(option); } };
  const docEvents = {}, windowEvents = {};
  const root = { dataset: { homeTheme: 'light' } };
  const byQuery = { '[data-night]': mode, '[data-menu-toggle]': toggle, '[data-hermano-search]': search,
    '[data-hermano-search-field]': field, '[data-hermano-search-status]': status };
  vm.runInNewContext(fs.readFileSync('public/js/home-public.js', 'utf8'), {
    document: { body, documentElement: root, querySelector: (selector) => byQuery[selector],
      getElementById: (id) => id === 'home-navigation' ? menu : select,
      addEventListener: (name, fn) => { docEvents[name] = fn; } },
    localStorage: {
      getItem() { if (storageFails) throw new Error('Bloqueado'); return stored; },
      setItem(key, value) { if (storageFails) throw new Error('Bloqueado'); stored = value; }
    },
    window: { addEventListener: (name, fn) => { windowEvents[name] = fn; } },
    Option: class { constructor(text, value) { this.textContent = text; this.value = value; } }
  });
  return { mode, toggle, menu, search, select, field, status, classes, root, docEvents, windowEvents, stored: () => stored };
}

test('conserva la preferencia de modo oscuro con la clave existente', () => {
  const instance = page({ stored: '1' });
  assert.equal(instance.classes.has('night-mode'), true);
  assert.equal(instance.mode.attributes['aria-pressed'], 'true');
  assert.equal(instance.root.dataset.homeTheme, 'dark');
  instance.mode.events.click();
  assert.equal(instance.classes.has('night-mode'), false);
  assert.equal(instance.stored(), '0');
  assert.equal(instance.mode.attributes['aria-label'], 'Activar modo oscuro');
});

test('el almacenamiento bloqueado no impide cambiar el tema ni usar el menú', () => {
  const instance = page({ storageFails: true });
  assert.doesNotThrow(() => instance.mode.events.click());
  assert.equal(instance.classes.has('night-mode'), true);
  instance.toggle.events.click();
  assert.equal(instance.menu.dataset.open, 'true');
});

test('el menú móvil abre y se cierra con Escape restaurando el foco', () => {
  const instance = page();
  instance.toggle.events.click();
  assert.equal(instance.toggle.attributes['aria-expanded'], 'true');
  instance.docEvents.keydown({ key: 'Escape' });
  assert.equal(instance.toggle.attributes['aria-expanded'], 'false');
  assert.equal(instance.menu.dataset.open, 'false');
  assert.equal(instance.toggle.focused, true);
});

test('un enlace del menú lo cierra sin impedir la navegación', () => {
  const instance = page();
  instance.toggle.events.click();
  instance.menu.events.click({ target: { closest: () => ({ tagName: 'A' }) } });
  assert.equal(instance.menu.dataset.open, 'false');
});

test('la búsqueda encuentra nombres y apellidos aunque se omitan tildes', () => {
  const instance = page();
  instance.search.value = 'alvaro';
  instance.search.events.input();
  assert.equal(instance.select.options.length, 2);
  assert.equal(instance.select.options[1].value, '2');
  assert.equal(instance.select.value, '2');
  instance.search.value = 'lopez';
  instance.search.events.input();
  assert.equal(instance.select.options[1].value, '3');
  assert.equal(instance.select.value, '');
});

test('una búsqueda vacía restaura todos los participantes y no inventa opciones', () => {
  const instance = page();
  instance.search.value = 'inexistente';
  instance.search.events.input();
  assert.equal(instance.select.options.length, 1);
  assert.match(instance.status.textContent, /No hay coincidencias/);
  instance.search.value = '';
  instance.search.events.input();
  assert.deepEqual(instance.select.options.map((option) => option.value), ['', '2', '3', '4']);
  assert.equal(instance.field.hidden, false);
});

test('sincroniza el tema cuando cambia desde otra pestaña', () => {
  const instance = page();
  instance.windowEvents.storage({ key: 'himnoNightMode', newValue: '1' });
  assert.equal(instance.classes.has('night-mode'), true);
});
