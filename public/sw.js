/* Service worker KORI (LOT 01.2) — R-OFF-01 / R-OFF-02
 * Cache uniquement les fichiers statiques et la page hors connexion.
 * Interdit : réponses API, données financières, jetons, HTML métier.
 */
const CACHE = 'kori-static-v1';
const PRECACHE = ['/offline.html', '/manifest.webmanifest'];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Jamais de cache pour l'API ni les pages applicatives dynamiques.
  if (url.pathname.startsWith('/api/') || req.headers.get('X-Inertia')) {
    return;
  }

  const isStatic =
    url.pathname.startsWith('/build/') ||
    url.pathname.startsWith('/icons/') ||
    url.pathname === '/manifest.webmanifest' ||
    url.pathname === '/offline.html' ||
    url.pathname === '/sw.js';

  if (!isStatic) {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline.html')),
    );
    return;
  }

  event.respondWith(
    caches.match(req).then((cached) => {
      const fetched = fetch(req)
        .then((res) => {
          if (res.ok) {
            const clone = res.clone();
            caches.open(CACHE).then((c) => c.put(req, clone));
          }
          return res;
        })
        .catch(() => cached || caches.match('/offline.html'));
      return cached || fetched;
    }),
  );
});
