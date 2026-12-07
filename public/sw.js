/*
 * Service worker: shell offline.
 * - Estáticos (CSS/JS/iconos): cache-first.
 * - Páginas HTML: SIEMPRE red (contienen datos personales; no se guardan en caché).
 *   Si no hay conexión se muestra /offline (en el idioma con el que se cacheó).
 */
const VERSION = 'v2';
const STATIC_CACHE = 'static-' + VERSION;
const SHELL = ['/offline', '/assets/app.css', '/assets/app.js', '/icon.svg'];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC_CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(() => caches.match('/offline')));
    return;
  }

  // Estáticos versionados (?v=mtime): una versión nueva es otra URL y se descarga;
  // al guardarla se borran las versiones anteriores del mismo fichero.
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icon')) {
    event.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        if (res.ok) {
          const copy = res.clone();
          caches.open(STATIC_CACHE).then(async (c) => {
            for (const k of await c.keys()) {
              if (new URL(k.url).pathname === url.pathname && k.url !== req.url) await c.delete(k);
            }
            await c.put(req, copy);
          });
        }
        return res;
      }).catch(() => caches.match(req, { ignoreSearch: true })))
    );
  }
});
