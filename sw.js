const CACHE_NAME = 'zonton-pwa-v2-0441';
/* 0.163: alleen wat nodig is om de site te openen; de 3D-pagina en de vertalingen worden pas geladen als iemand ze kiest.
   0.165 (besluit John 11-12): de startpagina maar één keer opslaan, en de Try-out Show pas als iemand hem opent (dan bewaart de offline-opslag hem vanzelf). 
   0.176: hersteld (was per ongeluk leeg sinds 0.169); het bestand met de getallen (rekenhart.js) ook meteen opslaan.
   0.180: ook de gedeelde rekensom (wassom.js). 0.181: veranderd.js. 0.189: mijlpalen.js. 0.241: wat-als/teaser.html. 0.247: wat-als/trailer.html.
   0.421: teaser en trailer pas opslaan als iemand ze opent (scheelt ongeveer 280 kB bij het eerste bezoek).
   0.270: de leefstijl-app (map lifestyle/) heeft een eigen offline-opslag (he-leefstijl-…); die wordt hier niet gewist. */
const CORE_ASSETS = [
  './',
  './manifest.json',
  './icon-192.png',
  './interface/profiel.js?v=0.441',
  './interface/scherm.js?v=0.441',
  './interface/hulp.js?v=0.441',
  './interface/oppad.js?v=0.441',
  './kraam/prijs.js?v=0.441',
  './kraam/knop.js?v=0.441',
  './wordfix.js?v=0.441',
  './taaltickets.js?v=0.441',
  './interface/team.js',
  './img/bot/team.svg',
  './img/bot/ama.svg',
  './modules.js?v=0.441',
  './steden.js?v=0.441',
  './veilig.js?v=0.441',
  './kaarttaal.js?v=0.441',
  './stand.js?v=0.441',
  './stem.js?v=0.441',
  './bundel.js?v=0.441',
  './labels.js?v=0.441',
  './rekenhart.js?v=0.441',
  './kas.js?v=0.441',
  './teller.js?v=0.441',
  './games/punten.js?v=0.441',
  './games/thuis.js?v=0.441',
  './startknop.js?v=0.441',
  './wassom.js?v=0.441',
  './veranderd.js?v=0.441',
  './mijlpalen.js?v=0.441',
  './interface/dc-prijzen.js?v=0.441',
  './snel.js?v=0.441'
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
        keys.filter((key) => key !== CACHE_NAME && key !== 'he-games-v1' && key.indexOf('he-leefstijl-') !== 0).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

const OFFLINE_TXT = {
  nl: 'Dit werkt nog niet zonder internet. Probeer het opnieuw als je weer internet hebt.',
  en: 'This does not work without internet yet. Try again when you are back online.',
  fr: 'Ceci ne fonctionne pas encore sans internet. Réessayez quand vous aurez de nouveau internet.',
  es: 'Esto todavía no funciona sin internet. Inténtalo de nuevo cuando tengas internet.',
  sw: 'Hii bado haifanyi kazi bila intaneti. Jaribu tena ukipata intaneti.',
  tw: 'Intanɛt nni hɔ a, eyi nnya nyɛ adwuma. San sɔ hwɛ berɛ a wowɔ intanɛt.',
  su: 'Yi mu walima fɔlɔ xa ɛntɛrɛnɛti mu na. A matɔ sɔnɔn xa ɛntɛrɛnɛti na.'
};
function offlinePage(lang) {
  const l = OFFLINE_TXT[lang] ? lang : 'en';
  return new Response('<!DOCTYPE html><html lang="' + l + '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;padding:32px 20px;font:700 17px/1.5 system-ui,sans-serif;text-align:center;color:#1d2433;background:#fff"><p role="status">' + OFFLINE_TXT[l] + '</p></body></html>',
    { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Network-first: updates are visible immediately when online, with offline cache fallback
  event.respondWith(
    /* 0.255: pagina's altijd vers bij de server navragen, zodat een oude 3D-pagina of film niet uit de browser-opslag komt */
    (req.mode === 'navigate' ? fetch(req.url, { cache: 'no-cache', credentials: 'same-origin', redirect: 'manual' }).then((r) => (r.type === 'opaqueredirect' ? fetch(req) : r)) : fetch(req))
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
            // index.html en de startpagina zijn hetzelfde bestand: val terug op wat er is.
            // 0.234: alleen voor de startpagina zelf; een spel of festival in een venster krijgt een korte melding
            const start = new URL(self.registration.scope).pathname;
            if (req.destination === 'document' && (url.pathname === start || url.pathname === start + 'index.html')) {
              return caches.match('./').then((r) => r || caches.match('./index.html'));
            }
            return offlinePage(url.searchParams.get('lang'));
          }
          return new Response('Offline', { status: 503, statusText: 'Offline' });
        })
      )
  );
});
