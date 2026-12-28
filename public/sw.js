const CACHE_NAME = 'roca-himnos-v2';
const APP_PATH = new URL('./', self.location.href).pathname.replace(/\/$/, '');
const BASE_URLS = [
  '/himnos',
  '/iglesias',
  '/coros',
  '/estudios',
  '/actividades'
].map((path) => APP_PATH + path);

function canCache(url) {
  if (url.origin !== self.location.origin || !url.pathname.startsWith(APP_PATH + '/')) return false;
  const path = url.pathname.slice(APP_PATH.length);
  if (path === '/js/session.js') return false;

  // Nunca guardar login, sesiones, roles, descargas ni formularios administrativos.
  return /^\/(himnos(?:\/\d+)?|iglesias|coros|estudios|actividades)\/?$/.test(path) ||
    /^\/(build|vendor|css|js|img|images)\//.test(path);
}

async function cacheResponse(cache, request, response) {
  if (response && response.status === 200 && !response.redirected &&
      !/no-store/i.test(response.headers.get('Cache-Control') || '')) {
    await cache.put(request, response.clone());
  }
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(CACHE_NAME)
      .then((cache) => Promise.all(BASE_URLS.map(async (url) => {
        try {
          await cacheResponse(cache, url, await fetch(url, { cache: 'no-store' }));
        } catch (error) {
          // Una página no disponible no debe impedir actualizar el service worker.
        }
      })))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((key) => key.startsWith('roca-himnos-') && key !== CACHE_NAME).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (!event.data) {
    return;
  }

  if (event.data.type === 'CLEAR_CACHE') {
    event.waitUntil(caches.delete(CACHE_NAME));
    return;
  }

  if (event.data.type !== 'CACHE_URLS' && event.data.type !== 'CACHE_ASSETS') {
    return;
  }

  const urls = Array.isArray(event.data.urls) ? event.data.urls : [];
  const requestId = event.data.requestId || null;

  event.waitUntil(
    caches.open(CACHE_NAME).then(async (cache) => {
      const total = urls.length;

      for (let i = 0; i < urls.length; i += 1) {
        try {
          const url = new URL(urls[i], self.location.href);
          if (canCache(url)) {
            await cacheResponse(cache, url.href, await fetch(url.href, { cache: 'no-store' }));
          }
        } catch (e) {
          // Ignore single failures.
        }

        if (requestId) {
          const progress = { type: 'CACHE_PROGRESS', requestId, current: i + 1, total };
          const clients = await self.clients.matchAll();
          clients.forEach((client) => client.postMessage(progress));
        }
      }

      if (requestId) {
        const done = { type: 'CACHE_DONE', requestId };
        const clients = await self.clients.matchAll();
        clients.forEach((client) => client.postMessage(done));
      }
    })
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);
  if (!canCache(url)) {
    return;
  }

  // Consultar primero al servidor; usar el catálogo guardado cuando no haya conexión.
  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    try {
      const response = await fetch(event.request);
      await cacheResponse(cache, event.request, response);
      return response;
    } catch (error) {
      return (await cache.match(event.request)) || Response.error();
    }
  })());
});
