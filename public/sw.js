// Hanya berkas tampilan yang disimpan. Halaman dan foto selalu diambil dari server.
const VERSI = 'koben-1', DASAR = ['/luring.html', '/app.css', '/img/menara.png', '/img/icon-192.png', '/font/jakarta.woff2'];
self.addEventListener('install', e => e.waitUntil(caches.open(VERSI).then(c => c.addAll(DASAR)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== VERSI).map(x => caches.delete(x)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  if (e.request.method !== 'GET' || new URL(e.request.url).origin !== location.origin) return;
  if (e.request.mode === 'navigate') return e.respondWith(fetch(e.request).catch(() => caches.match('/luring.html')));
  if (/^\/(app\.css|font\/|img\/)/.test(new URL(e.request.url).pathname)) e.respondWith(fetch(e.request).then(r => { if (r.ok) { const s = r.clone(); caches.open(VERSI).then(c => c.put(e.request, s)); } return r; }).catch(() => caches.match(e.request, { ignoreSearch: true })));
});
self.addEventListener('push', e => e.waitUntil(fetch('/notif/terbaru', { credentials: 'include', cache: 'no-store' }).then(r => r.json()).catch(() => ({ judul: 'Redaksi Koben', isi: 'Ada pemberitahuan baru.', url: '/notifikasi' }))
  .then(d => self.registration.showNotification(d.judul, { body: d.isi, icon: '/img/icon-192.png', badge: '/img/badge.png', data: d.url }))));
self.addEventListener('notificationclick', e => { e.notification.close(); e.waitUntil(clients.matchAll({ type: 'window' }).then(w => w.length ? w[0].navigate(e.notification.data).then(x => x.focus()) : clients.openWindow(e.notification.data))); });
