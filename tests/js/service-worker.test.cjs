const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function worker(base = 'http://localhost/roca/public/sw.js') {
  const listeners = {};
  const saved = new Map();
  const deleted = [];
  const fetched = [];
  let offline = false;
  const cache = {
    put: async (request, response) => saved.set(typeof request === 'string' ? request : request.url, response),
    match: async (request) => saved.get(typeof request === 'string' ? request : request.url)
  };
  const context = vm.createContext({
    URL, Response,
    self: {
      location: new URL(base), addEventListener: (name, fn) => { listeners[name] = fn; },
      skipWaiting: async () => {}, clients: { claim: async () => {}, matchAll: async () => [] }
    },
    caches: {
      open: async () => cache,
      keys: async () => ['roca-himnos-v1', 'roca-himnos-v2', 'otra-aplicacion'],
      delete: async (key) => { deleted.push(key); }
    },
    fetch: async (request) => {
      fetched.push(typeof request === 'string' ? request : request.url);
      if (offline) throw new Error('Sin conexión');
      return new Response('versión actual', { status: 200 });
    }
  });
  vm.runInContext(fs.readFileSync('public/sw.js', 'utf8'), context);
  return {
    listeners, saved, fetched, deleted, setOffline: () => { offline = true; },
    allowed: (path) => vm.runInContext(`canCache(new URL(${JSON.stringify(path)}, self.location.href))`, context)
  };
}

test('administración, tokens y descargas nunca se interceptan ni cachean', () => {
  for (const base of ['http://localhost/sw.js', 'http://localhost/roca/public/sw.js']) {
    const instance = worker(base);
    const prefix = new URL('./', base).pathname.replace(/\/$/, '');
    for (const path of ['/login', '/register', '/roles', '/roles/ultimo/descargar', '/hermanos',
      '/session/csrf-token', '/descargar/pdf/1', '/js/session.js', '/himnos/offline-list']) {
      assert.equal(instance.allowed(prefix + path), false, path);
      instance.listeners.fetch({ request: { method: 'GET', url: 'http://localhost' + prefix + path },
        respondWith: () => assert.fail('Se interceptó una petición privada') });
    }
    assert.equal(instance.allowed(prefix + '/himnos'), true);
    assert.equal(instance.allowed(prefix + '/himnos/12'), true);
    assert.equal(instance.allowed(prefix + '/build/assets/app.js'), true);
    assert.equal(instance.allowed('https://externo.example/himnos'), false);
  }
});

test('una página pública usa la respuesta nueva y conserva respaldo sin conexión', async () => {
  const instance = worker();
  const url = 'http://localhost/roca/public/himnos/12';
  instance.saved.set(url, new Response('versión anterior'));
  let result;
  const event = { request: { method: 'GET', url }, respondWith: (value) => { result = value; } };
  instance.listeners.fetch(event);
  assert.equal(await (await result).text(), 'versión actual');
  instance.setOffline();
  instance.listeners.fetch(event);
  assert.equal(await (await result).text(), 'versión actual');
});

test('la actualización limpia la caché anterior sin borrar otras aplicaciones', async () => {
  const instance = worker();
  let work;
  instance.listeners.activate({ waitUntil: (value) => { work = value; } });
  await work;
  assert.deepEqual(instance.deleted, ['roca-himnos-v1']);
});

test('el precargado sin conexión también rechaza URLs de sesión y roles', async () => {
  const instance = worker();
  let work;
  instance.listeners.message({
    data: { type: 'CACHE_URLS', urls: ['/roca/public/login', '/roca/public/session/csrf-token',
      '/roca/public/descargar/pdf/1', '/roca/public/himnos/12'] },
    waitUntil: (value) => { work = value; }
  });
  await work;
  assert.deepEqual(instance.fetched, ['http://localhost/roca/public/himnos/12']);
});

test('las respuestas no-store se respetan', async () => {
  const source = fs.readFileSync('public/sw.js', 'utf8');
  let saved = false;
  const context = vm.createContext({ URL, self: { location: new URL('http://localhost/sw.js'), addEventListener() {} },
    cache: { put: async () => { saved = true; } },
    response: new Response('privado', { headers: { 'Cache-Control': 'private, no-store' } }) });
  vm.runInContext(source, context);
  await vm.runInContext('cacheResponse(cache, "/himnos", response)', context);
  assert.equal(saved, false);
});
