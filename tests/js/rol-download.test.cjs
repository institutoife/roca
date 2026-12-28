const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function page({ exists = true, error = false } = {}) {
  const events = {};
  const openButton = { addEventListener(name, fn) { this[name] = fn; }, focus() { this.focused = true; } };
  const closeButtons = [0, 1].map(() => ({ addEventListener(name, fn) { this[name] = fn; } }));
  const modal = {
    open: false, dataset: { open: error ? 'true' : 'false' },
    showModal() { this.open = true; },
    close() { this.open = false; if (events.close) events.close(); },
    querySelectorAll: () => closeButtons,
    addEventListener: (name, fn) => { events[name] = fn; },
    getBoundingClientRect: () => ({ left: 100, right: 500, top: 100, bottom: 500 })
  };
  vm.runInNewContext(fs.readFileSync('public/js/rol-download.js', 'utf8'), {
    document: { getElementById: () => exists ? modal : null, querySelectorAll: () => [openButton] }
  });
  return { modal, events, openButton, closeButtons };
}

test('el botón individual abre el modal al pulsarlo', () => {
  const instance = page();
  assert.equal(instance.modal.open, false);
  instance.openButton.click();
  assert.equal(instance.modal.open, true);
});

test('cerrar y cancelar devuelven el foco al botón de descarga', () => {
  const instance = page();
  for (const button of instance.closeButtons) {
    instance.openButton.click();
    instance.openButton.focused = false;
    button.click();
    assert.equal(instance.modal.open, false);
    assert.equal(instance.openButton.focused, true);
  }
});

test('solo el clic en el fondo cierra el modal y permite interactuar con el selector', () => {
  const instance = page();
  instance.openButton.click();
  instance.events.click({ target: {}, clientX: 200, clientY: 200 });
  assert.equal(instance.modal.open, true);
  instance.events.click({ target: instance.modal, clientX: 200, clientY: 200 });
  assert.equal(instance.modal.open, true);
  instance.events.click({ target: instance.modal, clientX: 50, clientY: 50 });
  assert.equal(instance.modal.open, false);
});

test('una selección rechazada vuelve a abrir el modal al regresar a la portada', () => {
  assert.equal(page({ error: true }).modal.open, true);
});

test('la portada sin un rol disponible no intenta abrir un modal', () => {
  assert.doesNotThrow(() => page({ exists: false }));
});
