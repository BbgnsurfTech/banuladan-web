// Draws the lines between a name and its children, and keeps the open part of the tree in sight.
document.addEventListener('alpine:init', () => {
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
});
