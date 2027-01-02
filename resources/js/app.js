import passkey from './passkeys';
import phoneNotes from './phone-notes';

// Android says early that it can install the site, before the page is ready to offer it.
let offer = null;
addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    offer = event;
});
const worker = document.querySelector('meta[name=phone-worker]')?.content;
if (worker) navigator.serviceWorker?.register(worker).catch(() => {});
phoneNotes();

// Opens the next page without loading the whole site again. Links need nothing special in the views.
// Files, other sites, new tabs and places on the same page are left to the browser, and so is a page marked data-whole.
const whole = () => document.querySelector('[data-whole]');
document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const to = new URL(link.href);
    const here = to.hash && to.pathname + to.search === location.pathname + location.search;
    if (to.origin !== location.origin || link.target || link.hasAttribute('download') || here || whole() || !window.Livewire) return;
    event.preventDefault();
    window.Livewire.navigate(to.href);
});

// Livewire says nothing when the next page cannot be fetched. Then the browser goes there itself, and shows what is wrong.
const get = window.fetch;
window.fetch = (address, options) => {
    const answer = get(address, options);
    if (options?.headers?.['X-Livewire-Navigate']) answer.catch((error) => error.name === 'AbortError' || location.assign(address));
    return answer;
};

// The front page is for visitors. The installed app, and a member in the browser of a phone, go to the home of the app instead.
const standalone = () => navigator.standalone || matchMedia('(display-mode: standalone)').matches;
const begin = () => {
    const start = document.querySelector('meta[name=app-start]');
    if (start && (standalone() || ('member' in start.dataset && matchMedia('(max-width: 63.99rem)').matches))) location.replace(start.content);
};

// Someone who opened a link from a message has no page of this site to go back to.
let inside = document.referrer.startsWith(location.origin + '/');

// The menu and the bars stay where they are when the next page opens. What is marked data-stays is not drawn again.
// It only takes over what is different in the next page: where the reader is, the title, the counts, the language, what they may see.
const like = (now, next) => {
    if (now.isEqualNode(next)) return;
    if (now.nodeType !== Node.ELEMENT_NODE) return void (now.data = next.data);
    for (const { name } of [...now.attributes]) if (!next.hasAttribute(name)) now.removeAttribute(name);
    // setAttribute() refuses names like "@click".
    for (const one of next.attributes) if (now.getAttribute(one.name) !== one.value) now.setAttributeNode(one.cloneNode());
    const [old, fresh] = [[...now.childNodes], [...next.childNodes]];
    if (old.length !== fresh.length) return now.replaceChildren(...fresh);
    old.forEach((part, i) => part.nodeName === fresh[i].nodeName ? like(part, fresh[i]) : part.replaceWith(fresh[i]));
};
const staying = () => new Map([...document.querySelectorAll('[data-stays]')].map((part) => [part.dataset.stays, part]));
const unpress = () => document.querySelectorAll('[data-next]').forEach((link) => link.removeAttribute('data-next'));
let kept = null; // the newest counts, because "Back" shows a page with the counts of an earlier moment
document.addEventListener('livewire:navigate', (event) => {
    unpress();
    kept = event.detail.cached ? {} : null;
    if (event.defaultPrevented || event.detail.history) return;
    const { origin, pathname } = event.detail.url;
    [...document.querySelectorAll('.app-tabs a')].find((link) => link.href === origin + pathname)?.setAttribute('data-next', '');
});
document.addEventListener('livewire:navigating', (event) => {
    unpress();
    const before = staying();
    const bar = before.get('bar');
    if (kept && bar) kept.waiting = window.Alpine.$data(bar).waiting;
    event.detail.onSwap(() => staying().forEach((next, name) => {
        const now = before.get(name);
        if (!now) return;
        if (kept) {
            const counts = [now, next].map((part) => [...part.querySelectorAll('[data-fresh]')]);
            counts[1].forEach((count, i) => counts[0][i] && count.replaceWith(counts[0][i].cloneNode(true)));
        }
        like(now, next);
        // Alpine starts again in what stayed. A part inside another would still see the old data of the outer one.
        now.querySelectorAll('*').forEach((part) => delete part._x_dataStack);
        next.replaceWith(now);
    }));
});
document.addEventListener('livewire:navigated', () => {
    unpress();
    if (kept?.waiting !== undefined) dispatchEvent(new CustomEvent('requests-counted', { detail: { count: kept.waiting } }));
    kept = null;
});

// "Back" shows a page as it was left. A page with a saved draft is fetched again, because the draft is newer than that copy.
const withDrafts = new Set();
document.addEventListener('livewire:navigating', (event) => {
    event.detail.onSwap(begin);
    inside = true;
    if (document.querySelector('[data-draft]')) withDrafts.add(location.pathname + location.search);
});
let back = false;
document.addEventListener('livewire:navigate', (event) => {
    back = event.detail.history;
    if (!event.detail.history || !(whole() || withDrafts.has(event.detail.url.pathname + event.detail.url.search))) return;
    event.preventDefault();
    if (!whole()) teller?.go(); // A page marked data-whole may ask the reader to stay.
    location.reload();
});

// After an update of the site, the pages belong to a newer version of this file.
const version = () => document.querySelector('meta[name=site-version]')?.content;
const started = version();
let first = true;
document.addEventListener('livewire:navigated', () => {
    if (version() && version() !== started) return location.reload();
    // Someone who listens to the page or uses the keyboard starts at the new page, not at the end of the old one.
    if (!first && !location.hash && document.activeElement === document.body) document.getElementById('page')?.focus({ preventScroll: true });
    first = false;
});

// The part of the page that shows what the site is doing. Every page has its own, but the site is watched only once.
let teller = null;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('passkey', passkey);

    window.Alpine.data('installer', () => ({
        open: false,
        steps: false,
        apple: /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
        phone: false,
        init() {
            this.phone = !standalone() && (this.apple || /Android/.test(navigator.userAgent));
            // Someone who said "Not now" is asked again after a month.
            let asked = 0;
            try { asked = Number(localStorage.getItem('install-asked')); } catch { /* storage is switched off */ }
            this.open = this.phone && Date.now() - asked > 30 * 86400000;
            this.done = () => { this.open = this.phone = false; };
            addEventListener('appinstalled', this.done);
        },
        destroy() {
            removeEventListener('appinstalled', this.done);
        },
        // Android shows its own question. An iPhone has none, so the page shows the steps.
        async install() {
            if (!offer) {
                this.steps = true;
                return;
            }
            const now = offer;
            offer = null;
            now.prompt();
            const { outcome } = await now.userChoice;
            outcome === 'accepted' ? this.open = false : this.later();
        },
        ask() {
            this.open = true;
            this.$nextTick(() => this.$root.scrollIntoView({ block: 'center' }));
            this.install();
        },
        later() {
            this.open = this.steps = false;
            try { localStorage.setItem('install-asked', Date.now()); } catch { /* asked again on the next page */ }
        },
    }));

    // The code of the second step (resources/views/components/code.blade.php). The boxes only show what stands in the field.
    window.Alpine.data('sixNumbers', () => ({
        value: '',
        from: -1,
        to: -1,
        look() {
            const field = this.$refs.field;
            const active = document.activeElement === field;
            this.value = field.value;
            this.from = active ? Math.min(field.selectionStart, 5) : -1;
            this.to = active ? Math.max(field.selectionEnd, this.from + 1) : -1;
        },
        here(i) {
            return i >= this.from && i < this.to;
        },
        // Runs before Livewire reads the field. A number typed among six takes the place of the one after it.
        tidy() {
            const field = this.$refs.field;
            const clean = (text) => text.replace(/\D/g, '');
            const at = clean(field.value.slice(0, field.selectionStart)).length;
            let text = clean(field.value);
            if (text.length === 7) text = text.slice(0, at) + text.slice(at + 1);
            text = text.slice(0, 6);
            if (field.value !== text) {
                field.value = text;
                field.setSelectionRange(at, at);
            }
            this.look();
        },
        // A whole code replaces what is there, also when it is copied with a space or with words around it.
        paste(event) {
            const code = event.clipboardData?.getData('text').match(/(?<!\d)\d{3}[\s-]?\d{3}(?!\d)/)?.[0];
            if (!code) return;
            event.preventDefault();
            this.$refs.field.value = code;
            this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
        },
        // Pressing a box chooses its number, so that the next one typed replaces it.
        press(event) {
            const field = this.$refs.field;
            const box = field.getBoundingClientRect();
            const i = Math.floor((event.clientX - box.left) / box.width * 6);
            i < field.value.length ? field.setSelectionRange(i, i + 1) : field.setSelectionRange(6, 6);
            this.look();
        },
        // A code that was sent and was wrong is replaced by typing the next one.
        again() {
            if (this.$refs.field.value.length === 6) this.$refs.field.select();
            this.look();
        },
    }));

    // Asking to join on a phone: three short steps of one form. Each is checked before the next one opens.
    window.Alpine.data('joinSteps', () => ({
        step: 0,
        init() {
            this.free = window.Livewire.interceptMessage(({ message, onFinish }) => {
                if ([...message.actions].some((action) => action.name === 'send')) onFinish(() => setTimeout(() => this.wrong()));
            });
        },
        destroy() {
            this.free?.();
        },
        part(step) {
            return this.$root.querySelector(`[data-step="${step}"]`);
        },
        next() {
            const bad = [...this.part(this.step).querySelectorAll('input, select, textarea')].find((field) => !field.checkValidity());
            bad ? bad.reportValidity() : this.go(this.step + 1);
        },
        go(step) {
            this.step = step;
            this.$nextTick(() => {
                this.part(step).querySelector('h2').focus({ preventScroll: true });
                document.querySelector('#page h1').scrollIntoView({ block: 'start' });
            });
        },
        // The key "Go" of a phone's keyboard opens the next step. Only the last one sends.
        enter(event) {
            if (this.step === 2 || !event.target.matches('input') || !matchMedia('(width < 64rem)').matches) return;
            event.preventDefault();
            this.next();
        },
        // The server found something in an earlier step.
        wrong() {
            const step = this.$root?.querySelector('[data-step]:has(.error, .text-alert)')?.dataset.step;
            if (step !== undefined && Number(step) !== this.step) this.go(Number(step));
        },
    }));

    // The bar at the top on a phone. It shows the title of the page once the title itself has scrolled away.
    window.Alpine.data('appBar', () => ({
        past: false,
        init() {
            const title = document.querySelector('#page h1');
            if (!title) return;
            this.watch = new IntersectionObserver(([seen]) => { this.past = !seen.isIntersecting && seen.boundingClientRect.top < 100; }, { rootMargin: '-64px 0px 0px' });
            this.watch.observe(title);
        },
        destroy() {
            this.watch?.disconnect();
        },
        back(event) {
            if (!inside || history.length < 2) return;
            event.preventDefault();
            history.back();
        },
    }));

    // The logo with a moving ring while the site works on something, then "Done" or what went wrong.
    window.Alpine.data('teller', (words) => ({
        busy: 0,
        slow: false,
        long: false,
        quick: false,
        good: false,
        reload: false,
        text: '',
        leaving: false,
        going: false,
        timers: [],
        init() {
            const watching = teller;
            teller = this;
            if (words.next && !back) this.tell(words.next, true);
            if (words.trouble && !back) this.tell(words.trouble, false);
            if (!watching) this.watch();
        },
        watch() {
            // Looking around only shows a thin line. The update page shows its own steps.
            const light = ['previousPage', 'nextPage', 'gotoPage', 'setPage', 'choose', 'clear', 'toggle', 'showMe', 'showWaiting', 'startJoining', 'edit', 'sortBy', 'change', 'open', 'back', 'keep', 'go', 'everything', 'clearWare', 'addStep', 'addLine', 'removeLine', 'switchLine', 'removeStep', 'write', 'leave', 'addName', 'dropName', 'filter', 'show', 'finishLater', 'moveUp', 'dropUpload', 'correct', 'drop', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'];
            // The page Ask says itself what it is doing.
            const silent = ['prepare', 'backup', 'fetch', 'keepDraft', 'ask', 'step', 'hear', '__lazyLoad'];
            window.Livewire.interceptMessage(({ message, onSend, onFinish }) => {
                const names = [...message.actions].map((action) => action.name).filter((name) => !silent.includes(name));
                const heavy = names.some((name) => !name.startsWith('$') && !light.includes(name));
                let sent = false;
                onSend(() => {
                    if (!names.length) return;
                    sent = true;
                    heavy ? teller.start() : teller.line();
                });
                onFinish(() => {
                    if (sent) heavy ? teller.stop() : teller.line(false);
                });
            });
            window.Livewire.interceptRequest(({ request, onError, onFailure, onRedirect }) => {
                // Saving a draft goes on when the reader leaves the page, and says by itself that it failed.
                const names = [...request.messages].flatMap((message) => [...message.actions].map((action) => action.name));
                const draft = names.length > 0 && names.every((name) => name === 'keepDraft');
                // Browsers refuse this for more than 64 KB.
                if (draft && new Blob([request.options.body]).size < 60000) request.options.keepalive = true;
                onRedirect(() => { teller.leaving = true; });
                onError(({ response, preventDefault }) => {
                    if (words.debug && response.status >= 500 && response.status !== 503) return;
                    preventDefault();
                    if (draft && ![403, 404, 419].includes(response.status)) return;
                    teller.reload = [403, 404, 419].includes(response.status);
                    teller.tell(words.errors[response.status] ?? words.broken, false);
                });
                // A request also stops when the reader goes to another page. That is not a problem.
                onFailure(() => draft || setTimeout(() => teller.leaving || teller.tell(words.offline, false), 200));
            });
            // A page that is kept for "Back" opens at once. A place on the same page opens without a new teller.
            document.addEventListener('livewire:navigate', (event) => event.defaultPrevented || event.detail.cached || teller.go());
            document.addEventListener('livewire:navigated', () => teller.going && teller.reset());
            addEventListener('pagehide', () => { teller.leaving = true; });
            document.addEventListener('submit', (event) => {
                if (event.defaultPrevented || event.target.matches('[data-quiet], [target=_blank]')) return;
                teller.start();
                teller.leaving = true;
            });
        },
        start() {
            this.reset();
            this.busy++;
            this.later(() => { this.slow = true; }, 250);
            this.later(() => { this.long = true; }, 8000);
        },
        // The next page is on its way. Until it is there, the reader can still choose another one.
        go() {
            if (this.busy) return; // It was saved and now opens the next page, or another link was chosen.
            this.start();
            this.going = true;
        },
        // While the next page loads, the ring keeps turning.
        stop() {
            this.busy = Math.max(0, this.busy - 1);
            if (this.leaving) this.busy = 1;
            if (!this.busy) this.slow = this.long = false;
        },
        line(on = true) {
            clearTimeout(this.wait);
            this.quick = false;
            if (on) this.wait = setTimeout(() => { this.quick = true; }, 250);
        },
        tell(text, good) {
            const reload = this.reload;
            this.reset();
            Object.assign(this, { text, good, reload, busy: 0, slow: false, long: false });
            if (good) return this.later(() => { this.good = false; }, Math.max(3000, text.length * 75));
            if (!this.$refs.bad.open) this.$refs.bad.showModal();
        },
        // Goes to the first part of the form that was not right.
        after() {
            this.reload = false;
            const wrong = [...document.querySelectorAll('main [aria-invalid=true], main [role=alert], main .error')].find((part) => part.offsetParent && part.textContent + (part.value ?? 'x') !== '' && part.getClientRects().length);
            wrong?.scrollIntoView({ block: 'center' });
            if (wrong?.matches('input, select, textarea')) wrong.focus();
        },
        later(what, time) {
            this.timers.push(setTimeout(what, time));
        },
        reset() {
            this.timers.forEach(clearTimeout);
            Object.assign(this, { timers: [], good: false, slow: false, long: false, reload: false, busy: 0, leaving: false, going: false });
        },
    }));

    // Saves a form a moment after someone stops typing, and at once when they leave a box. See the trait KeepsDraft.
    window.Alpine.data('draft', (parts, kept) => ({
        kept,
        failed: false,
        sent: false,
        init() {
            const form = this.$root.closest('form');
            const off = new AbortController();
            this.off = off;
            for (const event of ['input', 'change', 'pointerdown', 'keydown']) form.addEventListener(event, () => { this.sent = false; }, { capture: true, signal: off.signal });
            form.addEventListener('focusout', () => this.save(), { signal: off.signal });
            // What is sent is no draft any more. When something in it was wrong, the server keeps it.
            form.addEventListener('submit', () => { this.sent = true; this.stop(); }, { capture: true, signal: off.signal });
            addEventListener('online', () => this.failed && this.later(0), { signal: off.signal });
            document.addEventListener('visibilitychange', () => document.hidden && this.leave(), { signal: off.signal });
            addEventListener('pagehide', () => this.leave(), { signal: off.signal });
            for (const event of ['livewire:navigate', 'livewire:navigating']) document.addEventListener(event, () => this.leave(), { signal: off.signal });
            this.watch = window.Alpine.effect(() => {
                const now = JSON.stringify(parts.map((part) => this.$wire.$get(part)));
                const changed = this.before !== undefined && this.before !== now;
                this.before = now;
                if (changed && !this.sent) this.later(500);
            });
        },
        destroy() {
            this.stop();
            this.off.abort();
            window.Alpine.release(this.watch);
        },
        later(time) {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.save(), time);
        },
        stop() {
            clearTimeout(this.timer);
            this.timer = null;
        },
        save() {
            if (!this.timer) return;
            this.stop();
            if (!this.$root?.isConnected) return; // The server closed the form, and kept what was in it.
            this.$wire.keepDraft().then(() => { this.failed = false; }, () => {
                this.failed = true;
                this.later(8000);
            });
        },
        // Livewire waits a moment before it sends, and then the page is already gone. So this sends the same request at once.
        leave() {
            const uri = window.livewireScriptConfig?.uri ?? document.querySelector('[data-update-uri]')?.dataset.updateUri;
            if (!this.timer || !uri || this.last === this.before) return;
            this.last = this.before;
            const component = this.$wire.__instance;
            const body = JSON.stringify({
                _token: document.querySelector('[data-csrf]')?.dataset.csrf ?? window.livewireScriptConfig?.csrf,
                components: [{ snapshot: component.getEncodedSnapshotWithLatestChildrenMergedIn(), updates: component.getUpdates(), calls: [{ method: 'keepDraft', params: [], metadata: {} }] }],
            });
            fetch(uri, { method: 'POST', body, headers: { 'Content-type': 'application/json', 'X-Livewire': '1' }, keepalive: new Blob([body]).size < 60000 }).catch(() => {});
        },
        answer({ id, kept }) {
            if (id !== this.$wire.$id) return;
            this.kept = kept;
        },
    }));

    // Draws the lines between a name and its children, and keeps the open part of the tree in sight.
    window.Alpine.data('familyTree', () => ({
        init() {
            this.watch = new MutationObserver(() => requestAnimationFrame(() => { this.draw(); this.follow(); }));
            this.watch.observe(this.$refs.columns, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-open'] });
            this.size = new ResizeObserver(() => this.draw());
            this.size.observe(this.$refs.columns);
            document.fonts?.ready.then(() => this.draw());
            requestAnimationFrame(() => { this.draw(); this.toMarked('auto'); });
            this.off = window.Livewire?.on('tree-shown', () => setTimeout(() => { this.draw(); this.toMarked(); }, 60));
        },
        destroy() {
            this.watch.disconnect();
            this.size.disconnect();
            this.off?.();
        },
        calm: () => (matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'),
        draw() {
            const box = this.$refs.columns.getBoundingClientRect();
            if (!box.width) return;
            const right = document.dir === 'rtl';
            const bend = right ? -22 : 22;
            let d = '';
            this.$refs.columns.querySelectorAll('[data-open]').forEach((from) => {
                const a = from.getBoundingClientRect();
                const x = (right ? a.left : a.right) - box.left, y = a.top + a.height / 2 - box.top;
                from.closest('ul').parentElement.nextElementSibling?.querySelectorAll('[data-id]').forEach((to) => {
                    const b = to.getBoundingClientRect();
                    const X = (right ? b.right : b.left) - box.left, Y = b.top + b.height / 2 - box.top;
                    d += `M${x} ${y}C${x + bend} ${y} ${X - bend} ${Y} ${X} ${Y}`;
                });
            });
            this.$refs.lines.setAttribute('d', d);
        },
        // After a name is opened: show its children's column, and go up when that column is shorter than the scroll.
        follow() {
            if (this.hold) return;
            const last = [...this.$refs.columns.querySelectorAll('[data-open]')].pop()?.closest('ul').parentElement.nextElementSibling;
            if (!last) return;
            const view = this.$root.getBoundingClientRect(), box = last.getBoundingClientRect(), gap = 20;
            const left = box.right > view.right - gap ? box.right - view.right + gap : box.left < view.left + gap ? box.left - view.left - gap : 0;
            const up = box.top + last.querySelector('ul').offsetHeight < view.top + 120;
            if (left || up) this.$root.scrollTo({ left: this.$root.scrollLeft + left, top: up ? 0 : this.$root.scrollTop, behavior: this.calm() });
        },
        toMarked(behavior) {
            const name = this.$refs.columns.querySelector('[data-marked]');
            if (!name) return;
            this.hold = true;
            setTimeout(() => (this.hold = false), 700);
            const view = this.$root.getBoundingClientRect(), box = name.getBoundingClientRect();
            this.$root.scrollBy({ left: box.left + box.width / 2 - view.left - view.width / 2, top: box.top - view.top - view.height / 2, behavior: behavior ?? this.calm() });
        },
    }));

    // The tree on a phone. Keeps the chosen faces in the middle of their rows, and draws the line from each to its children.
    window.Alpine.data('familyRows', () => ({
        init() {
            this.off = new AbortController();
            this.depth = this.rows().length;
            this.watch = new MutationObserver(() => requestAnimationFrame(() => this.settle()));
            this.watch.observe(this.$root, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-open', 'data-all'] });
            this.size = new ResizeObserver(() => this.draw());
            this.size.observe(this.$root);
            this.$root.addEventListener('scroll', () => this.soon(), { capture: true, passive: true, signal: this.off.signal });
            document.fonts?.ready.then(() => this.draw());
            requestAnimationFrame(() => {
                this.centre('auto');
                this.draw();
                // "Back" returns to where the reader was.
                if (!scrollY) this.toMarked('auto');
            });
            this.quit = window.Livewire?.on('tree-shown', () => setTimeout(() => { this.centre('auto'); this.toMarked(); }, 60));
        },
        destroy() {
            this.off.abort();
            this.watch.disconnect();
            this.size.disconnect();
            cancelAnimationFrame(this.next);
            this.quit?.();
        },
        calm: () => (matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'),
        rows() {
            return [...this.$root.querySelectorAll('.tree-row')];
        },
        soon() {
            cancelAnimationFrame(this.next);
            this.next = requestAnimationFrame(() => this.draw());
        },
        settle() {
            if (!this.$root?.offsetWidth) return;
            this.centre();
            this.draw();
            const deeper = this.rows().length > this.depth;
            this.depth = this.rows().length;
            if (deeper && !this.hold) this.follow();
        },
        centre(behavior) {
            this.rows().forEach((row) => {
                const face = row.querySelector('[data-marked]') ?? row.querySelector('[data-open]');
                if (!face || row.dataset.all === 'true') return;
                const list = face.parentElement.getBoundingClientRect(), box = face.getBoundingClientRect();
                const left = box.left + box.width / 2 - list.left - list.width / 2;
                if (Math.abs(left) > 2) face.parentElement.scrollBy({ left, behavior: behavior ?? this.calm() });
            });
        },
        draw() {
            if (!this.$root?.offsetWidth) return;
            this.rows().forEach((row, at, rows) => {
                const stem = row.querySelector('.stem'), from = rows[at - 1]?.querySelector('[data-open] > *');
                if (!stem || !from) return;
                const box = stem.getBoundingClientRect(), face = from.getBoundingClientRect();
                const middle = box.width / 2, centre = face.left + face.width / 2 - box.left;
                const x = Math.min(box.width - 10, Math.max(10, centre));
                const y = x === centre && rows[at - 1].dataset.all !== 'true' ? face.bottom - box.top : 0;
                const side = Math.sign(middle - x), bend = Math.min(9, Math.abs(middle - x) / 2), turn = box.height / 2;
                stem.firstElementChild.setAttribute('d', `M${x} ${y}V${turn - bend}Q${x} ${turn} ${x + side * bend} ${turn}H${middle - side * bend}Q${middle} ${turn} ${middle} ${turn + bend}V${box.height}`);
            });
        },
        // The part of the screen between the bar at the top and the one at the bottom.
        view() {
            const bar = document.querySelector('.app-tabs');
            return { top: (document.querySelector('header')?.getBoundingClientRect().bottom ?? 0) + 8, bottom: innerHeight - (bar?.offsetHeight ?? 0) - 12 };
        },
        // Shows the new row, without losing the face that was pressed.
        follow() {
            const rows = this.rows(), last = rows.at(-1).getBoundingClientRect(), above = rows.at(-2)?.getBoundingClientRect();
            const { top, bottom } = this.view();
            const down = Math.min(last.bottom - bottom, (above ?? last).top - top);
            if (down > 0) scrollBy({ top: down, behavior: this.calm() });
        },
        toMarked(behavior) {
            const face = this.$root?.offsetWidth && this.$root.querySelector('[data-marked]');
            if (!face) return;
            this.hold = true;
            setTimeout(() => (this.hold = false), 700);
            const { top, bottom } = this.view(), box = face.getBoundingClientRect();
            scrollBy({ top: box.top + box.height / 2 - (top + bottom) / 2, behavior: behavior ?? this.calm() });
        },
    }));

    // A question on the page Ask. The words change while the site works, and the answer then appears word by word.
    // The page Ask. The box with the question holds a "dictation", so no name here may be one of its names.
    window.Alpine.data('chat', (words) => ({
        waiting: false,
        asked: '',
        seen: [],
        word: words[0],
        fading: false,
        init() {
            this.calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.inside = this.$root.closest('.helper-panel') ? this.$root : null; // in the window over a page, the chat scrolls and not the page
        },
        destroy() {
            this.left = true;
            this.hush();
            clearInterval(this.writing);
        },
        enter(event) {
            // On a phone the key makes a new line, because there is a button right beside it.
            if (event.shiftKey || event.isComposing || matchMedia('(pointer: coarse)').matches) return;
            event.preventDefault();
            event.target.form.requestSubmit();
        },
        // The box is as high as its words. Newer browsers do this by themselves.
        grow(box) {
            if (CSS.supports('field-sizing', 'content')) return;
            box.style.height = 'auto';
            box.style.height = box.scrollHeight + 2 + 'px';
        },
        // With a place, the question that stands there is asked anew. That button sends an event, because it is gone from the page before the answer comes.
        async send(again = null, old = '') {
            const typed = this.$wire.question, question = old || typed.trim();
            if (this.waiting) return;
            if (!question) return this.$root.querySelector('textarea').focus();
            this.finish?.();
            Object.assign(this, { waiting: true, asked: question, seen: [] });
            this.talk();
            this.$nextTick(() => this.$refs.waiting.scrollIntoView({ block: 'center', behavior: this.calm ? 'auto' : 'smooth' }));
            let answered = false;
            try {
                let more = await this.$wire.ask(again);
                this.$wire.question = '';
                if (more === 'earlier') return this.earlier();
                while (more && !this.left) {
                    const step = await this.$wire.step();
                    this.seen = [...new Set([...this.seen, ...step.seen])];
                    more = step.more;
                    answered = step.answered;
                }
            } catch { /* What went wrong opens in the middle of the page. */ }
            if (this.left) return;
            this.hush();
            this.waiting = false;
            const last = [...this.$refs.talk.querySelectorAll('[data-answer]')].pop();
            if (answered) this.$dispatch('helper-answered');
            answered && last ? this.tell(last) : this.$wire.question = typed;
        },
        // The same question had an answer already. The site opened it, and it is not written out slowly again.
        earlier() {
            this.hush();
            this.waiting = false;
            this.$nextTick(() => this.$refs.talk.querySelector('[data-found]')?.scrollIntoView({ block: 'nearest', behavior: this.calm ? 'auto' : 'smooth' }));
        },
        talk() {
            let at = 0;
            this.word = words[0];
            this.turning = setInterval(() => {
                this.fading = true;
                setTimeout(() => { at = at < words.length - 1 ? at + 1 : 1; this.word = words[at]; this.fading = false; }, 200);
            }, 2400);
        },
        hush() {
            clearInterval(this.turning);
        },
        tell(answer) {
            const place = answer.querySelector('[data-words]'), after = answer.querySelector('[data-after]');
            const parts = place.textContent.match(/\s*\S+/g) ?? [];
            const end = () => this.inside?.getBoundingClientRect().bottom ?? innerHeight, high = () => this.inside?.clientHeight ?? innerHeight;
            const follow = () => { if (place.getBoundingClientRect().bottom > end() - 160) (this.inside ?? window).scrollBy({ top: place.getBoundingClientRect().bottom - end() + 220 }); };
            if (this.calm) return answer.scrollIntoView({ block: 'center' });
            let at = 0;
            place.setAttribute('aria-busy', 'true');
            place.textContent = '';
            after.hidden = true;
            answer.scrollIntoView({ block: 'center' });
            this.finish = () => {
                clearInterval(this.writing);
                place.textContent = parts.join('');
                place.removeAttribute('aria-busy');
                after.hidden = false;
                this.finish = null;
                if (answer.offsetHeight < high() - 220) answer.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            };
            // Long answers go faster, so that nobody waits for words that are already here.
            const pace = Math.max(12, Math.min(45, 4000 / parts.length));
            this.writing = setInterval(() => {
                place.textContent += parts[at++] ?? '';
                follow();
                if (at >= parts.length) this.finish();
            }, pace);
        },
    }));

    // The round button of the AI helper and the window it opens (resources/views/components/helper.blade.php).
    // Both stay when the next page opens, so a conversation goes on while the reader looks at the people in an answer.
    window.Alpine.data('helper', () => ({
        open: false,
        hello: false,
        news: false, // an answer arrived while the window was closed
        away: false, // out of the way on a phone while the reader scrolls down
        init() {
            let last = scrollY;
            this.scrolled = () => {
                const end = innerHeight + scrollY > document.documentElement.scrollHeight - 80;
                if (Math.abs(scrollY - last) < 8 && !end) return;
                this.away = scrollY > last && scrollY > 80 && !end;
                last = scrollY;
            };
            this.moved = () => {
                this.away = false;
                if (this.$refs.panel.matches(':modal')) this.close();
            };
            // The keyboard of a phone covers the lower part of the page, and the window has to stand above it.
            this.fit = () => {
                const seen = window.visualViewport, style = this.$refs.panel.style;
                style.setProperty('--seen', seen.height + 'px');
                style.setProperty('--covered', Math.max(0, innerHeight - seen.height - seen.offsetTop) + 'px');
            };
            addEventListener('scroll', this.scrolled, { passive: true });
            document.addEventListener('livewire:navigate', this.moved);
            window.visualViewport?.addEventListener('resize', this.fit);
            window.visualViewport?.addEventListener('scroll', this.fit);
            // It introduces itself once on each device.
            let met = true;
            try { met = Boolean(localStorage.getItem('helper-met')); } catch { /* storage is switched off */ }
            if (!met) this.greeting = setTimeout(() => {
                this.hello = true;
                this.met();
                this.greeting = setTimeout(() => { this.hello = false; }, 12000);
            }, 1500);
        },
        destroy() {
            clearTimeout(this.greeting);
            removeEventListener('scroll', this.scrolled);
            document.removeEventListener('livewire:navigate', this.moved);
            window.visualViewport?.removeEventListener('resize', this.fit);
            window.visualViewport?.removeEventListener('scroll', this.fit);
        },
        met() {
            try { localStorage.setItem('helper-met', '1'); } catch { /* it says hello again on the next visit */ }
        },
        show() {
            clearTimeout(this.greeting);
            this.met();
            Object.assign(this, { open: true, hello: false, news: false });
            const panel = this.$refs.panel;
            // On a phone it covers the page. On a wide screen the page beside it can still be used.
            matchMedia('(width < 48rem)').matches ? panel.showModal() : panel.show();
            // On a phone this would open the keyboard over the examples.
            if (matchMedia('(pointer: fine)').matches) panel.querySelector('textarea')?.focus();
        },
        close() {
            this.$refs.panel.close();
        },
        closed() {
            this.open = false;
            this.$dispatch('helper-closed'); // stops a recording
            this.$nextTick(() => this.$refs.button.focus({ preventScroll: true }));
        },
    }));

    // The guide: marks the topic that is being read, and keeps it in sight in the menu.
    window.Alpine.data('guide', () => ({
        now: '',
        title: '',
        passed: false,
        init() {
            this.topics = [...this.$root.querySelectorAll('article[id]')];
            this.$nextTick(() => (this.topics.some((topic) => topic.id === location.hash.slice(1)) ? this.go(location.hash.slice(1)) : this.read()));
        },
        // The last topics cannot reach the top of the screen, so a topic that was chosen stays marked until the reader moves on.
        go(id) {
            this.mark(this.topics.find((topic) => topic.id === id));
            this.hold = Date.now() + 600;
        },
        read() {
            this.passed = this.$refs.menu.getBoundingClientRect().bottom < 60;
            if (Date.now() < this.hold) return;
            const end = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
            const line = end ? innerHeight : Math.min(260, innerHeight * 0.4);
            this.mark(this.topics.filter((topic) => topic.getBoundingClientRect().top <= line).pop() ?? this.topics[0]);
        },
        mark(topic) {
            if (!topic || topic.id === this.now) return;
            this.now = topic.id;
            this.title = topic.dataset.title;
            const menu = this.$refs.menu, link = menu.querySelector(`a[href="#${topic.id}"]`), view = menu.getBoundingClientRect(), box = link.getBoundingClientRect();
            if (menu.scrollHeight > menu.clientHeight && (box.top < view.top + 40 || box.bottom > view.bottom - 40)) menu.scrollBy({ top: box.top + box.height / 2 - view.top - view.height / 2 });
        },
    }));

    // The links to a family book (resources/views/components/book-links.blade.php). The page fetches the book, and then the reader
    // says where it goes. Phones only open their own window for that right after a press, so it always takes a press of its own.
    window.Alpine.data('book', (words) => ({
        apple: /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
        sharing: false,
        making: false,
        part: 0,
        file: null,
        told: '',
        wrong: '',
        init() {
            const test = new File(['%PDF'], 'book.pdf', { type: 'application/pdf' });
            this.sharing = (this.apple || /Android/.test(navigator.userAgent)) && Boolean(navigator.canShare?.({ files: [test] }));
        },
        destroy() {
            this.stop();
        },
        get size() {
            return this.file ? `${Math.max(0.1, this.file.size / 1048576).toFixed(1)} MB` : '';
        },
        async get(event) {
            const link = event.target.closest('a');
            // An old iPhone, and the small browser inside another Android app, cannot keep a file from a page. There the link works by itself.
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || (this.apple && !this.sharing) || /; wv\)/.test(navigator.userAgent)) return;
            event.preventDefault();
            if (this.making) return;
            const off = this.off = new AbortController();
            Object.assign(this, { making: true, part: 0, file: null, told: '', wrong: '' });
            this.show();
            try {
                const answer = await fetch(link.href, { redirect: 'manual', signal: off.signal });
                // Not paid any more, or signed out. The site says so on the page it sends the reader to.
                if (answer.type === 'opaqueredirect') {
                    this.making = false;
                    return location.assign(link.href);
                }
                if (!answer.ok || !answer.headers.get('Content-Type')?.startsWith('application/pdf')) throw Object.assign(new Error(), { status: answer.status });
                const all = answer.headers.get('Content-Encoding') ? 0 : Number(answer.headers.get('Content-Length'));
                const parts = [];
                let here = 0;
                for (const reader = answer.body.getReader(); ;) {
                    const { done, value } = await reader.read();
                    if (done) break;
                    parts.push(value);
                    here += value.length;
                    if (all) this.part = Math.min(100, Math.floor((here / all) * 100));
                }
                const name = answer.headers.get('Content-Disposition')?.match(/filename="?([^";]+)/)?.[1] ?? 'family.pdf';
                this.file = new File(parts, name, { type: 'application/pdf' });
            } catch (error) {
                if (off.signal.aborted) return;
                this.wrong = words.errors[error.status] ?? words.lost;
            }
            this.making = false;
            this.show();
        },
        stop() {
            this.off?.abort();
            this.making = false;
        },
        show() {
            this.$nextTick(() => this.$refs.box?.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
        },
        // Asks where to put the book when the browser can, and otherwise hands it to the downloads.
        async save() {
            const { file } = this;
            this.told = this.wrong = '';
            if (window.showSaveFilePicker) {
                try {
                    const place = await window.showSaveFilePicker({ suggestedName: file.name, types: [{ accept: { 'application/pdf': ['.pdf'] } }] });
                    const pen = await place.createWritable();
                    await pen.write(file);
                    await pen.close();
                    this.told = words.kept.replace(':name', () => place.name);
                    this.show();
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') return; // The reader closed the window.
                }
            }
            const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(file), download: file.name });
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 60000);
            this.told = words.down.replace(':name', () => file.name);
            this.show();
        },
        async share() {
            this.told = this.wrong = '';
            try {
                await navigator.share({ files: [this.file] });
                if (this.apple) this.told = words.shared;
            } catch (error) {
                if (error.name !== 'AbortError') this.wrong = words.failed;
            }
        },
    }));

    // A form with a file, which is sent as soon as it is chosen. On a slow connection that takes a while, so the form
    // shows how much has arrived. A press on the button is kept until the file is here. See <x-file> and <x-send>.
    window.Alpine.data('upload', (name) => ({
        sending: 0,
        part: 0,
        waiting: false,
        here: false,
        lost: false,
        init() {
            const form = this.$root;
            const off = new AbortController();
            this.off = () => off.abort();
            const on = (event, what, capture = false) => form.addEventListener(event, what, { capture, signal: off.signal });
            on('livewire-upload-start', () => {
                this.sending++;
                Object.assign(this, { part: 0, here: false, lost: false });
            });
            on('livewire-upload-progress', (event) => { this.part = event.detail.progress; });
            on('livewire-upload-finish', () => this.end(true));
            on('livewire-upload-error', () => this.end(false)); // the server says what is wrong with the file
            on('livewire-upload-cancel', () => this.end(false));
            on('submit', (event) => {
                if (!this.sending) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                this.waiting = true;
            }, true);
            // Another file can be chosen once this one is here, or after "Cancel".
            on('click', (event) => {
                if (!this.sending || event.target.type !== 'file') return;
                event.preventDefault();
                event.stopImmediatePropagation();
            }, true);
            // Without a connection Livewire would wait for the file for ever.
            this.free = window.Livewire.interceptRequest(({ request, onError, onFailure }) => {
                const ours = () => [...request.messages].some((message) => message.component.id === this.$wire.$id && [...message.actions].some((action) => ['_startUpload', '_finishUpload', '_uploadErrored'].includes(action.name)));
                const lose = () => {
                    if (!this.sending || !ours()) return;
                    this.stop();
                    this.lost = true;
                };
                onError(lose);
                onFailure(lose);
            });
        },
        destroy() {
            this.off();
            this.free();
        },
        stop() {
            for (let left = this.sending; left > 0; left--) this.$wire.$cancelUpload(name);
        },
        end(here) {
            this.sending = Math.max(0, this.sending - 1);
            if (this.sending) return;
            const go = here && this.waiting;
            Object.assign(this, { here, waiting: false });
            // Livewire first finishes the request that brought the file.
            if (go) setTimeout(() => this.$root?.isConnected && this.$root.requestSubmit());
        },
    }));

    // A photo in a form. It is made smaller here and sent at once, and the form keeps it when it is saved.
    window.Alpine.data('photo', (name, longest = 1200) => ({
        preview: null,
        busy: false,
        part: 0,
        wrong: false,
        async open(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file || this.busy) return;
            this.busy = true;
            this.wrong = false;
            this.part = 0;
            this.$dispatch('photo-start');
            try {
                const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const part = Math.min(1, longest / Math.max(image.width, image.height));
                const canvas = Object.assign(document.createElement('canvas'), { width: Math.max(1, Math.round(image.width * part)), height: Math.max(1, Math.round(image.height * part)) });
                const pen = canvas.getContext('2d');
                pen.fillStyle = '#fff';
                pen.fillRect(0, 0, canvas.width, canvas.height);
                pen.imageSmoothingQuality = 'high';
                pen.drawImage(image, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
                await new Promise((done, fail) => this.$wire.upload(name, new File([blob], 'picture.jpg', { type: 'image/jpeg' }), done, fail, (event) => { this.part = event.detail.progress; }));
                this.preview = canvas.toDataURL('image/jpeg', 0.8);
            } catch {
                this.wrong = true;
            }
            this.busy = false;
            this.$dispatch('photo-end');
        },
    }));

    // Records an elder, or takes a sound file. It is sent in small parts, already while someone speaks,
    // so that a phone that dies or loses its connection costs a few seconds and not the whole story.
    window.Alpine.data('recorder', (to, largest, words) => ({
        state: 'empty', // empty, recording, paused, sending or ready
        can: Boolean(navigator.mediaDevices?.getUserMedia && window.MediaRecorder),
        time: 0,
        sent: 0,
        size: 0,
        waiting: false,
        wrong: '',
        sound: null,
        init() {
            if (this.$wire.token) this.state = 'ready';
            this.off = new AbortController();
            addEventListener('beforeunload', (event) => this.busy && event.preventDefault(), { signal: this.off.signal });
            addEventListener('online', () => this.waiting && this.send(), { signal: this.off.signal });
        },
        destroy() {
            this.gone = true;
            this.off.abort();
            clearTimeout(this.again);
            this.quiet();
            if (this.sound) URL.revokeObjectURL(this.sound);
        },
        get busy() {
            return ['recording', 'paused', 'sending'].includes(this.state);
        },
        get clock() {
            const two = (n) => String(n).padStart(2, '0'), all = Math.round(this.time);
            return (all >= 3600 ? Math.floor(all / 3600) + ':' : '') + two(Math.floor(all / 60) % 60) + ':' + two(all % 60);
        },
        get part() {
            return this.size ? Math.floor((this.sent / this.size) * 100) : 0;
        },
        fresh() {
            clearTimeout(this.again);
            this.token = [...crypto.getRandomValues(new Uint8Array(16))].map((n) => n.toString(16).padStart(2, '0')).join('');
            this.parts = [];
            this.done = false;
            Object.assign(this, { time: 0, sent: 0, size: 0, waiting: false, wrong: '' });
            if (this.sound) URL.revokeObjectURL(this.sound);
            this.sound = null;
        },
        async record() {
            this.wrong = '';
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
            } catch (error) {
                this.wrong = error.name === 'NotFoundError' ? words.none : words.refused;
                return;
            }
            if (this.gone) return this.quiet();
            this.fresh();
            // The first kind plays on every phone. Not every browser can record it.
            const type = ['audio/mp4;codecs=mp4a.40.2', 'audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus'].find((one) => MediaRecorder.isTypeSupported(one));
            this.recorder = new MediaRecorder(this.stream, { ...(type && { mimeType: type }), audioBitsPerSecond: 32000 });
            this.recorder.ondataavailable = ({ data }) => {
                if (!data.size || this.wrong) return;
                this.parts.push(data);
                this.size += data.size;
                if (this.size > largest) this.stop(); // The rest would be refused, so what was said until now is kept.
                this.send();
            };
            this.recorder.onstop = () => {
                this.quiet();
                if (this.wrong) return;
                this.done = true;
                this.state = 'sending';
                this.send();
            };
            this.stream.getAudioTracks()[0].onended = () => this.stop();
            this.recorder.start(5000);
            this.state = 'recording';
            this.tick();
            this.awake();
        },
        tick() {
            let last = performance.now();
            clearInterval(this.ticking);
            this.ticking = setInterval(() => {
                const now = performance.now();
                if (this.state === 'recording') this.time += (now - last) / 1000;
                last = now;
            }, 250);
        },
        // A phone that goes to sleep stops the recording.
        async awake() {
            try { this.lock = await navigator.wakeLock?.request('screen'); } catch { /* it stays as it was */ }
        },
        pause() {
            this.recorder.pause();
            this.state = 'paused';
        },
        resume() {
            this.recorder.resume();
            this.state = 'recording';
            this.awake();
        },
        stop() {
            if (this.recorder?.state !== 'inactive') this.recorder?.stop();
        },
        quiet() {
            clearInterval(this.ticking);
            if (this.recorder && this.recorder.state !== 'inactive') {
                this.recorder.ondataavailable = this.recorder.onstop = null;
                this.recorder.stop();
            }
            this.stream?.getTracks().forEach((track) => track.stop());
            this.lock?.release().catch(() => {});
            this.lock = null;
        },
        async choose(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            this.fresh();
            if (file.size > largest) {
                this.wrong = words.large;
                return;
            }
            this.parts = [file];
            this.size = file.size;
            this.done = true;
            this.state = 'sending';
            const probe = new Audio(this.sound = URL.createObjectURL(file));
            probe.onloadedmetadata = () => { if (Number.isFinite(probe.duration)) this.time = probe.duration; if (this.state === 'ready') this.$wire.seconds = Math.round(this.time); };
            this.send();
        },
        async send() {
            if (this.sending) return;
            this.sending = true;
            clearTimeout(this.again);
            const token = this.token;
            try {
                while (this.sent < this.size && !this.gone && token === this.token) {
                    const form = new FormData();
                    form.append('at', this.sent);
                    form.append('piece', new Blob(this.parts).slice(this.sent, this.sent + 524288), 'piece');
                    const answer = await fetch(to.replace('TOKEN', token), { method: 'POST', body: form, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': words.csrf } });
                    if (token !== this.token) break;
                    if (answer.status === 422) {
                        this.wrong = (await answer.json()).problem ?? words.broken;
                        this.quiet();
                        this.state = 'empty';
                        break;
                    }
                    if ([401, 403, 404, 419].includes(answer.status)) {
                        this.wrong = words.expired;
                        this.waiting = false;
                        this.quiet();
                        this.state = 'empty';
                        break;
                    }
                    if (!answer.ok) throw new Error(answer.status);
                    this.sent = (await answer.json()).at;
                    this.waiting = false;
                    // From here on a draft remembers it. The length is told now and then.
                    if (this.$wire.token !== token || this.time - this.$wire.seconds > 30) Object.assign(this.$wire, { token, seconds: Math.round(this.time) });
                }
            } catch {
                this.waiting = true;
                this.again = setTimeout(() => this.send(), 5000);
            }
            this.sending = false;
            if (this.gone) return;
            if (token !== this.token) return this.send();
            if (this.done && this.sent >= this.size && !this.wrong) {
                this.sound ??= URL.createObjectURL(new Blob(this.parts, { type: this.recorder?.mimeType }));
                this.$wire.token = token;
                this.$wire.seconds = Math.round(this.time);
                this.state = 'ready';
            }
        },
        async over() {
            this.fresh();
            this.state = 'empty';
            await this.$wire.dropUpload();
        },
    }));

    // Someone speaks instead of typing. The sound becomes a small WAV, because that is what every AI service takes, and goes up in pieces.
    window.Alpine.data('dictation', (to, longest, words) => ({
        state: 'empty', // empty, recording or writing
        can: Boolean(navigator.mediaDevices?.getUserMedia && window.MediaRecorder && window.OfflineAudioContext),
        time: 0,
        wrong: '',
        destroy() {
            this.gone = true;
            this.quiet();
        },
        get clock() {
            const all = Math.floor(this.time);
            return Math.floor(all / 60) + ':' + String(all % 60).padStart(2, '0');
        },
        async record() {
            this.wrong = '';
            let stream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
            } catch (error) {
                this.wrong = error.name === 'NotFoundError' ? words.none : words.refused;
                return;
            }
            this.stream = stream;
            if (this.gone) return this.quiet();
            const parts = [];
            this.recorder = new MediaRecorder(stream);
            this.recorder.ondataavailable = ({ data }) => data.size && parts.push(data);
            this.recorder.onstop = () => {
                this.quiet();
                this.write(new Blob(parts));
            };
            stream.getAudioTracks()[0].onended = () => this.stop();
            this.recorder.start();
            this.time = 0;
            this.state = 'recording';
            this.show(stream);
            const began = performance.now();
            this.ticking = setInterval(() => {
                this.time = (performance.now() - began) / 1000;
                if (this.time >= longest) this.stop();
            }, 250);
        },
        stop() {
            if (this.recorder?.state === 'recording') this.recorder.stop();
        },
        cancel() {
            this.quiet();
            this.state = 'empty';
        },
        // Where the page has a place for it, small bars show that the microphone hears something.
        show(stream) {
            const bars = [...(this.$refs.bars?.children ?? [])], Sound = window.AudioContext;
            if (!bars.length || !Sound) return;
            try {
                const context = this.hearing = new Sound(), ear = context.createAnalyser(), heard = new Uint8Array(ear.fftSize = 512), loud = bars.map(() => 0);
                context.createMediaStreamSource(stream).connect(ear);
                context.resume?.().catch(() => {});
                this.moving = setInterval(() => {
                    ear.getByteTimeDomainData(heard);
                    loud.push(Math.min(1, Math.max(...heard.map((n) => Math.abs(n - 128))) / 50));
                    loud.shift();
                    bars.forEach((bar, n) => { bar.style.height = 12 + loud[n] * 88 + '%'; });
                }, 90);
            } catch { /* the recording itself does not need the bars */ }
        },
        quiet() {
            clearInterval(this.ticking);
            clearInterval(this.moving);
            this.hearing?.close().catch(() => {});
            this.hearing = null;
            if (this.recorder?.state === 'recording') {
                this.recorder.onstop = null;
                this.recorder.stop();
            }
            this.stream?.getTracks().forEach((track) => track.stop());
        },
        async write(sound) {
            this.state = 'writing';
            try {
                const wav = await this.wav(sound), token = [...crypto.getRandomValues(new Uint8Array(16))].map((n) => n.toString(16).padStart(2, '0')).join('');
                for (let at = 0, tries = 0; at < wav.size;) {
                    const form = new FormData();
                    form.append('at', at);
                    form.append('piece', wav.slice(at, at + 524288), 'piece');
                    const answer = await fetch(to.replace('TOKEN', token), { method: 'POST', body: form, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': words.csrf } }).catch(() => null);
                    if (this.gone) return;
                    if (answer?.ok) {
                        at = (await answer.json()).at;
                        tries = 0;
                    } else if (answer?.status === 422) {
                        this.wrong = (await answer.json()).problem ?? words.broken;
                        break;
                    } else if (++tries > 3) {
                        throw new Error('not sent');
                    } else {
                        await new Promise((go) => setTimeout(go, 1500 * tries));
                    }
                }
                if (!this.wrong) await this.$wire[words.calls ?? 'listen'](token);
            } catch {
                this.wrong = words.broken;
            }
            this.state = 'empty';
        },
        // One channel with 16,000 steps a second is enough for speech.
        async wav(sound) {
            const rate = 16000, heard = await new OfflineAudioContext(1, 1, rate).decodeAudioData(await sound.arrayBuffer());
            const length = Math.min(heard.length, (longest + 2) * rate), view = new DataView(new ArrayBuffer(44 + length * 2));
            const write = (at, text) => [...text].forEach((letter, n) => view.setUint8(at + n, letter.charCodeAt(0)));
            write(0, 'RIFF'); view.setUint32(4, 36 + length * 2, true); write(8, 'WAVEfmt ');
            view.setUint32(16, 16, true); view.setUint16(20, 1, true); view.setUint16(22, 1, true); view.setUint32(24, rate, true);
            view.setUint32(28, rate * 2, true); view.setUint16(32, 2, true); view.setUint16(34, 16, true); write(36, 'data'); view.setUint32(40, length * 2, true);
            const channels = Array.from({ length: heard.numberOfChannels }, (_, n) => heard.getChannelData(n));
            for (let n = 0; n < length; n++) {
                const one = Math.max(-1, Math.min(1, channels.reduce((sum, channel) => sum + channel[n], 0) / channels.length));
                view.setInt16(44 + n * 2, one * 32767, true);
            }
            return new Blob([view], { type: 'audio/wav' });
        },
    }));

    // A sound that was recorded in a browser does not say how long it is, so the player cannot move in it. The site knows the length.
    window.Alpine.data('player', () => ({
        endless: false,
        at: 0,
        look() {
            this.endless = this.$refs.sound.duration === Infinity;
        },
        init() {
            if (this.$refs.sound.readyState) this.look();
        },
        move(seconds) {
            this.$refs.sound.currentTime = this.at = Number(seconds);
        },
        time(seconds) {
            const all = Math.floor(seconds), two = (n) => String(n).padStart(2, '0');
            return (all >= 3600 ? Math.floor(all / 3600) + ':' + two(Math.floor(all / 60) % 60) : Math.floor(all / 60)) + ':' + two(all % 60);
        },
    }));

    // The invitation as a message that can be changed, copied or taken to WhatsApp.
    window.Alpine.data('invitation', (messages, language) => ({
        language,
        message: messages[language],
        copied: false,
        init() {
            this.$watch('message', () => (this.copied = false));
        },
        write() {
            this.message = messages[this.language];
        },
        async copy() {
            try {
                await navigator.clipboard.writeText(this.message);
                this.copied = true;
            } catch {
                this.$refs.message.select();
                this.copied = document.execCommand('copy');
            }
        },
    }));

    window.Alpine.data('keeper', (text) => ({
        copied: false,
        async copy() {
            try {
                await navigator.clipboard.writeText(text);
                this.copied = true;
            } catch { /* the codes can still be written down */ }
        },
    }));

    // A member cuts a round picture out of a photo. Only the small square is sent, so it also works on a slow connection.
    window.Alpine.data('picture', () => ({
        photo: null,
        zoom: 1,
        x: 0.5,
        y: 0.5,
        held: null,
        busy: false,
        part: 0,
        wrong: false,
        async open(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            this.wrong = false;
            try {
                const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
                Object.assign(this, { photo: true, zoom: 1, x: 0.5, y: 0.5 });
                this.$root.image = image;
                this.draw();
            } catch {
                this.stop();
                this.wrong = true;
            }
        },
        draw() {
            const image = this.$root.image, pen = this.$refs.canvas.getContext('2d');
            const side = Math.min(image.width, image.height) / this.zoom;
            const inside = (at, whole) => Math.min(Math.max(at, side / 2 / whole), 1 - side / 2 / whole);
            this.x = inside(this.x, image.width);
            this.y = inside(this.y, image.height);
            pen.fillStyle = '#fff';
            pen.fillRect(0, 0, 512, 512);
            pen.imageSmoothingQuality = 'high';
            pen.drawImage(image, this.x * image.width - side / 2, this.y * image.height - side / 2, side, side, 0, 0, 512, 512);
        },
        shift(right, down) {
            const image = this.$root.image, side = Math.min(image.width, image.height) / this.zoom;
            this.x -= (right * side) / image.width;
            this.y -= (down * side) / image.height;
            this.draw();
        },
        hold(event) {
            this.held = [event.clientX, event.clientY];
            event.target.setPointerCapture(event.pointerId);
        },
        drag(event) {
            if (!this.held) return;
            const wide = event.target.clientWidth;
            this.shift((event.clientX - this.held[0]) / wide, (event.clientY - this.held[1]) / wide);
            this.held = [event.clientX, event.clientY];
        },
        move(event) {
            const way = { ArrowLeft: [-0.04, 0], ArrowRight: [0.04, 0], ArrowUp: [0, -0.04], ArrowDown: [0, 0.04] }[event.key];
            if (!way) return;
            event.preventDefault();
            this.shift(...way);
        },
        stop() {
            this.photo = null;
            this.$root.image = null;
        },
        async save() {
            this.busy = true;
            this.part = 0;
            this.wrong = false;
            try {
                if (this.photo) {
                    const blob = await new Promise((done) => this.$refs.canvas.toBlob(done, 'image/jpeg', 0.88));
                    await new Promise((done, fail) => this.$wire.upload('picture', new File([blob], 'picture.jpg', { type: 'image/jpeg' }), done, fail, (event) => { this.part = event.detail.progress; }));
                }
                await this.$wire.savePicture();
                if (!this.$root.querySelector('.error[role=alert]:not([x-show])')) this.stop();
            } catch {
                this.wrong = true;
            }
            this.busy = false;
        },
    }));
});
