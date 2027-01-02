// Notifications on this phone. The site writes to them in App\Support\Push, and the worker (resources/views/phone/worker.blade.php) shows them.
const apple = /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
const can = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
const remember = (name, value) => { try { localStorage.setItem(name, value); } catch { /* storage is switched off */ } };
const recall = (name) => { try { return localStorage.getItem(name); } catch { return null; } };
const bytes = (key) => Uint8Array.from(atob(key.replace(/-/g, '+').replace(/_/g, '/')), (letter) => letter.charCodeAt(0));
const same = (one, key) => one && btoa(String.fromCharCode(...new Uint8Array(one))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') === key.replace(/=+$/, '');

// The worker may never get ready, for example in a private window.
const ready = () => Promise.race([navigator.serviceWorker.ready, new Promise((_, fail) => setTimeout(() => fail(new Error('no worker')), 10000))]);

// Asks the browser for an address at which the site can reach it, and brings it to the site.
async function connect(key) {
    const { pushManager } = await ready();
    let address = await pushManager.getSubscription();
    if (address && !same(address.options.applicationServerKey, key)) {
        await address.unsubscribe();
        address = null;
    }
    address ??= await pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(key) });
    const answer = await fetch('/phone/notes', {
        method: 'POST', body: JSON.stringify(address),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('[data-csrf]')?.dataset.csrf ?? window.livewireScriptConfig?.csrf },
    });
    if (!answer.ok) throw new Error('not kept');
    remember('notes-address', address.endpoint);
}

// A phone sometimes gets a new address, and the site can get a new key. Where notifications are on, they then stay on.
async function renew() {
    const key = document.querySelector('meta[name=phone-notes]')?.content;
    if (!key || !can || Notification.permission !== 'granted') return;
    const address = await (await ready()).pushManager.getSubscription();
    if (!address || address.endpoint !== recall('notes-address') || !same(address.options.applicationServerKey, key)) await connect(key);
}

export default function phoneNotes() {
    renew().catch(() => {});
    // Someone pressed a notification while the site was open.
    navigator.serviceWorker?.addEventListener('message', ({ data }) => {
        if (typeof data?.open !== 'string' || !data.open.startsWith('/') || data.open.startsWith('//')) return;
        // A page marked data-whole may ask the reader to stay.
        document.querySelector('[data-whole]') || !window.Livewire ? location.assign(data.open) : window.Livewire.navigate(data.open);
    });

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('phoneNotes', (key, on, words) => ({
            on,
            can,
            busy: false,
            refused: can && Notification.permission === 'denied',
            // On an iPhone only the site on the Home Screen can show them.
            install: !can && apple && !(navigator.standalone || matchMedia('(display-mode: standalone)').matches),
            offer: can && !on && Notification.permission !== 'denied' && Date.now() - Number(recall('notes-asked')) > 30 * 86400000,
            async start() {
                if (this.busy) return;
                this.busy = true;
                try {
                    // First, because a browser only asks right after someone pressed a button.
                    const answer = await Notification.requestPermission();
                    this.refused = answer === 'denied';
                    if (answer === 'granted') {
                        await connect(key);
                        this.on = true;
                        this.offer = false;
                        this.$dispatch('told', { text: words.on, good: true });
                        this.$dispatch('phone-notes-on');
                    }
                } catch {
                    this.$dispatch('told', { text: words.failed, good: false });
                }
                this.busy = false;
            },
            // The site forgets this phone first. Then it does not matter if the browser cannot.
            async stop(how) {
                await this.$wire[how]();
                this.on = false;
                if (can) ready().then(({ pushManager }) => pushManager.getSubscription()).then((address) => address?.unsubscribe()).catch(() => {});
            },
            later() {
                this.offer = false;
                remember('notes-asked', Date.now());
            },
        }));
    });
}
