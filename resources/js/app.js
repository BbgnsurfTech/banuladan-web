// Draws the lines between a name and its children, and keeps the open part of the tree in sight.
document.addEventListener('alpine:init', () => {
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
        timers: [],
        init() {
            // Looking around only shows a thin line. The update page shows its own steps.
            const light = ['previousPage', 'nextPage', 'gotoPage', 'setPage', 'choose', 'clear', 'toggle', 'showMe', 'showWaiting', 'startJoining', 'edit', 'sortBy', 'change', 'open', 'back', 'keep', 'go', 'everything', 'clearWare', 'addStep', 'addLine', 'removeLine', 'switchLine', 'removeStep', 'write', 'leave', 'addName', 'dropName', 'filter', 'show', 'moveUp', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'];
            const silent = ['prepare', 'backup', 'fetch'];
            window.Livewire.interceptMessage(({ message, onSend, onFinish }) => {
                const names = [...message.actions].map((action) => action.name).filter((name) => !silent.includes(name));
                const heavy = names.some((name) => !name.startsWith('$') && !light.includes(name));
                let sent = false;
                onSend(() => {
                    if (!names.length) return;
                    sent = true;
                    heavy ? this.start() : this.line();
                });
                onFinish(() => {
                    if (sent) heavy ? this.stop() : this.line(false);
                });
            });
            window.Livewire.interceptRequest(({ onError, onFailure, onRedirect }) => {
                onRedirect(() => { this.leaving = true; });
                onError(({ response, preventDefault }) => {
                    if (words.debug && response.status >= 500 && response.status !== 503) return;
                    preventDefault();
                    this.reload = [403, 404, 419].includes(response.status);
                    this.tell(words.errors[response.status] ?? words.broken, false);
                });
                // A request also stops when the reader goes to another page. That is not a problem.
                onFailure(() => setTimeout(() => this.leaving || this.tell(words.offline, false), 200));
            });
            addEventListener('pagehide', () => { this.leaving = true; });
            document.addEventListener('submit', (event) => {
                if (event.defaultPrevented || event.target.matches('[data-quiet], [target=_blank]')) return;
                this.start();
                this.leaving = true;
            });
            if (words.next) this.tell(words.next, true);
        },
        start() {
            this.reset();
            this.busy++;
            this.later(() => { this.slow = true; }, 250);
            this.later(() => { this.long = true; }, 8000);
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
            Object.assign(this, { timers: [], good: false, slow: false, long: false, reload: false, busy: 0, leaving: false });
        },
    }));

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

    // A photo in a form. It is made smaller here and sent at once, and the form keeps it when it is saved.
    window.Alpine.data('photo', (name) => ({
        preview: null,
        busy: false,
        wrong: false,
        async open(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file || this.busy) return;
            this.busy = true;
            this.wrong = false;
            this.$dispatch('photo-start');
            try {
                const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const part = Math.min(1, 1200 / Math.max(image.width, image.height));
                const canvas = Object.assign(document.createElement('canvas'), { width: Math.max(1, Math.round(image.width * part)), height: Math.max(1, Math.round(image.height * part)) });
                const pen = canvas.getContext('2d');
                pen.fillStyle = '#fff';
                pen.fillRect(0, 0, canvas.width, canvas.height);
                pen.imageSmoothingQuality = 'high';
                pen.drawImage(image, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
                await new Promise((done, fail) => this.$wire.upload(name, new File([blob], 'picture.jpg', { type: 'image/jpeg' }), done, fail));
                this.preview = canvas.toDataURL('image/jpeg', 0.8);
            } catch {
                this.wrong = true;
            }
            this.busy = false;
            this.$dispatch('photo-end');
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

    // A member cuts a round picture out of a photo. Only the small square is sent, so it also works on a slow connection.
    window.Alpine.data('picture', () => ({
        photo: null,
        zoom: 1,
        x: 0.5,
        y: 0.5,
        held: null,
        busy: false,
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
            this.wrong = false;
            try {
                if (this.photo) {
                    const blob = await new Promise((done) => this.$refs.canvas.toBlob(done, 'image/jpeg', 0.88));
                    await new Promise((done, fail) => this.$wire.upload('picture', new File([blob], 'picture.jpg', { type: 'image/jpeg' }), done, fail));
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
