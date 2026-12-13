const CACHE_NAME = 'zonton-pwa-v2-0208';
/* 0.163: alleen wat nodig is om de site te openen; de 3D-pagina en de vertalingen worden pas geladen als iemand ze kiest.
   0.165 (besluit John 11-12): de startpagina maar één keer opslaan, en de Try-out Show pas als iemand hem opent (dan bewaart de offline-opslag hem vanzelf). 
   0.176: hersteld (was per ongeluk leeg sinds 0.169); het bestand met de getallen (rekenhart.js) ook meteen opslaan.
   0.180: ook de gedeelde rekensom (wassom.js). 0.181: veranderd.js. 0.189: mijlpalen.js. */
const CORE_ASSETS = [
  './',
  './manifest.json',
  './icon-192.png',
  './rekenhart.js?v=0.208',
  './wassom.js?v=0.208',
  './veranderd.js?v=0.208',
  './mijlpalen.js?v=0.208'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(CORE_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME && key !== 'he-games-v1').map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Network-first: updates are visible immediately when online, with offline cache fallback
  event.respondWith(
    fetch(req)
      .then((res) => {
        if (res && res.status === 200 && res.type === 'basic') {
          const copy = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
        }
        return res;
      })
      .catch(() =>
        caches.match(req, { ignoreSearch: req.mode === 'navigate' }).then((cached) => {
          if (cached) return cached;
          if (req.mode === 'navigate') {
            // index.html en de startpagina zijn hetzelfde bestand: val terug op wat er is
            return caches.match('./').then((r) => r || caches.match('./index.html'));
          }
          return new Response('Offline', { status: 503, statusText: 'Offline' });
        })
      )
  );
});
