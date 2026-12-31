// Keeps one page on the phone, the one that says there is no internet. Pages with names of relatives are never stored, because phones are shared.
const box = 'offline-{{ $version }}';
const page = '{{ route('phone.offline', absolute: false) }}';
self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(box).then((cache) => cache.add(new Request(page, { cache: 'reload' }))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((names) => Promise.all(names.filter((name) => name !== box).map((name) => caches.delete(name)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
    event.respondWith(fetch(event.request).catch(() => caches.match(page).then((found) => found ?? Response.error())));
});
