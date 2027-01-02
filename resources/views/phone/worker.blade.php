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

// A notification. What it says was encrypted by the site for this phone alone, and names nobody. See App\Support\Push.
self.addEventListener('push', (event) => {
    let note = {};
    try { note = event.data.json(); } catch { /* an iPhone wants something to appear in any case */ }
    event.waitUntil(self.registration.showNotification(note.title ?? @js(config('family.name')), {
        body: note.text ?? '', lang: note.lang ?? '', dir: note.dir ?? 'auto', icon: @js(asset('brand/app-192.png')), tag: note.path ?? '/', renotify: true, data: { path: note.path ?? '/' },
    }));
});
// Opens the page in the site if it is open already, or else in a new window. Only ever a page of this site.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const to = new URL(event.notification.data?.path ?? '/', self.location.origin);
    if (to.origin !== self.location.origin) return;
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (open) => {
        const page = open.find((one) => one.visibilityState === 'visible') ?? open[0];
        if (!page) return self.clients.openWindow(to.href);
        await page.focus().catch(() => {});
        page.postMessage({ open: to.pathname + to.search + to.hash });
    }));
});
