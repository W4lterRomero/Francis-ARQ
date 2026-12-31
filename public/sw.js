importScripts('/site-sync.js');

const CACHE_NAME = 'francis-planos-v2';
const STATIC_ASSETS = ['/manifest.webmanifest', '/icons/icon.svg'];
const KEPT = [CACHE_NAME, SiteSync.FILES, SiteSync.SHEETS];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => !KEPT.includes(k)).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

// The browser calls this when the connection returns, even with the page closed (Chrome and Edge only).
self.addEventListener('sync', (event) => {
  if (event.tag === 'obra-sync') event.waitUntil(SiteSync.syncAll());
});

// Network first, so a new version always wins; with no usable signal, the copy kept on the tablet.
async function openPage(request, pathname) {
  try {
    return await fetch(request, { signal: AbortSignal.timeout(6000) });
  } catch (error) {
    const files = await caches.open(SiteSync.FILES);
    const kept = await files.match(pathname);
    if (kept) return kept;
    const last = await files.match(SiteSync.LAST_PAGE);
    if (last) return Response.redirect(await last.text());
    throw error;
  }
}

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  const url = new URL(event.request.url);
  if (url.origin !== location.origin) return;

  if (event.request.mode === 'navigate') {
    if (url.pathname === '/' || /^\/proyectos\/\d+\/obra$/.test(url.pathname)) event.respondWith(openPage(event.request, url.pathname));
    return;
  }
  if (url.pathname.startsWith('/adjuntos')) return;

  if (STATIC_ASSETS.includes(url.pathname) || url.pathname.startsWith('/build/') || url.pathname.startsWith('/hojas/')
    || url.pathname === '/site-sync.js' || /^\/livewire[^/]*\/livewire[^/]*\.js$/.test(url.pathname)) {
    event.respondWith(
      caches.match(event.request).then((cached) => cached || fetch(event.request))
    );
  }
});
