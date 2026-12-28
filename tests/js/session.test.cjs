const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function page({ fail = false, delay = false } = {}) {
  const handlers = {};
  const forms = [];
  const notices = new Map();
  const meta = { content: 'token-vencido' };
  const requests = [];
  let resolveFetch;
  const response = { ok: true, json: async () => ({ token: 'token-actual' }) };
  const deferred = delay ? new Promise((resolve) => { resolveFetch = () => resolve(response); }) : null;
  class Form {
    constructor(method = 'post', action = 'http://localhost/roca/public/roles/store') {
      this.method = method;
      this.action = action;
      this.input = { name: '_token', value: 'token-vencido', form: this };
      this.fields = { nombre: 'Dato escrito', archivo: { name: 'documento.pdf' } };
      this.sent = 0;
      forms.push(this);
    }
    querySelector() { return this.input; }
    appendChild(input) { this.input = input; }
    requestSubmit(submitter) {
      const event = eventFor(this, submitter);
      handlers.submit(event);
      if (!event.defaultPrevented) {
        this.sent += 1;
        this.lastSubmitter = submitter;
      }
    }
    submit() { this.sent += 1; }
  }
  const document = {
    currentScript: { src: 'http://localhost/roca/public/js/session.js' },
    querySelectorAll: () => forms.map((form) => form.input).filter(Boolean),
    querySelector: () => meta,
    getElementById: (id) => notices.get(id),
    createElement: () => ({ style: {}, setAttribute() {}, remove() { notices.delete(this.id); } }),
    body: { appendChild: (notice) => notices.set(notice.id, notice) },
    addEventListener: (name, fn) => { handlers[name] = fn; }
  };
  const window = { addEventListener: (name, fn) => { handlers[name] = fn; } };
  const context = vm.createContext({
    window, document, location: new URL('http://localhost/roca/public/roles/create'),
    HTMLFormElement: Form, URL, AbortSignal, WeakSet,
    fetch: async (url, options) => {
      requests.push({ url, options });
      if (fail) throw new Error('Sin conexión');
      return deferred || response;
    }
  });
  vm.runInContext(fs.readFileSync('public/js/session.js', 'utf8'), context);
  return { window, handlers, Form, meta, requests, notices, resolveFetch };
}

function eventFor(form, submitter) {
  return { target: form, submitter, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
}

const tick = () => new Promise((resolve) => setImmediate(resolve));

test('un formulario vencido se envía con token nuevo y conserva datos, archivos y botón', async () => {
  const instance = page();
  const form = new instance.Form();
  const archivo = form.fields.archivo;
  const button = { isConnected: true, getAttribute: () => null };
  instance.handlers.submit(eventFor(form, button));
  assert.equal(form.sent, 0);
  await tick();
  assert.equal(form.sent, 1);
  assert.equal(form.input.value, 'token-actual');
  assert.equal(instance.meta.content, 'token-actual');
  assert.equal(form.fields.nombre, 'Dato escrito');
  assert.equal(form.fields.archivo, archivo);
  assert.equal(form.lastSubmitter, button);
  assert.equal(instance.requests[0].url, 'http://localhost/roca/public/session/csrf-token');
  assert.equal(instance.requests[0].options.cache, 'no-store');
});

test('el doble clic durante la renovación no duplica el envío', async () => {
  const instance = page({ delay: true });
  const form = new instance.Form();
  instance.handlers.submit(eventFor(form));
  instance.handlers.submit(eventFor(form));
  assert.equal(instance.requests.length, 1);
  instance.resolveFetch();
  await tick();
  assert.equal(form.sent, 1);
});

test('el cierre de sesión programático renueva el token antes de enviar', async () => {
  const instance = page();
  const form = new instance.Form('post', 'http://localhost/roca/public/logout');
  form.submit();
  assert.equal(form.sent, 0);
  await tick();
  assert.equal(form.sent, 1);
  assert.equal(form.input.value, 'token-actual');
});

test('sin conexión conserva el formulario y muestra un aviso', async () => {
  const instance = page({ fail: true });
  const form = new instance.Form();
  instance.handlers.submit(eventFor(form));
  await tick();
  assert.equal(form.sent, 0);
  assert.equal(form.fields.nombre, 'Dato escrito');
  assert.equal(form.input.value, 'token-vencido');
  assert.match(instance.notices.get('session-notice').textContent, /Sus datos siguen/);
});

test('descargas GET, formularios externos y envíos AJAX no se interceptan', () => {
  const instance = page();
  for (const form of [new instance.Form('get'), new instance.Form('post', 'https://externo.example/form')]) {
    const event = eventFor(form);
    instance.handlers.submit(event);
    assert.equal(event.defaultPrevented, false);
  }
  const ajax = eventFor(new instance.Form());
  ajax.preventDefault();
  instance.handlers.submit(ajax);
  assert.equal(instance.requests.length, 0);
});

test('los envíos AJAX comparten una renovación en curso y reciben el token actual', async () => {
  const instance = page({ delay: true });
  const a = instance.window.RocaSession.refresh();
  const b = instance.window.RocaSession.refresh();
  assert.equal(a, b);
  assert.equal(instance.requests.length, 1);
  instance.resolveFetch();
  assert.equal(await a, 'token-actual');
});
