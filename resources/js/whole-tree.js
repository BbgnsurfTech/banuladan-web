// A family at a glance (App\Livewire\ShowWholeTree). One drawing serves the screen, the picture and the PDF.
// Everything is measured in units: one unit is one pixel when nothing is zoomed.
import { keeps } from './keep-file';

const WIDE = 108, GAP = 10, FACE = 46, ROW = 30, TRUNK = 20, AROUND = 36;
const PICTURE = 16e6; // pixels: an iPhone draws no larger canvas
const PAPERS = [['A4', 595, 842], ['A3', 842, 1191], ['A2', 1191, 1684], ['A1', 1684, 2384], ['A0', 2384, 3370]];

// Puts a name on lines that fit under a face. A word that is too long is cut in two.
function fold(name, measure) {
    const lines = [''];
    for (let word of name.split(/\s+/)) {
        const longer = lines.at(-1) ? `${lines.at(-1)} ${word}` : word;
        if (measure(longer) <= WIDE) {
            lines[lines.length - 1] = longer;
            continue;
        }
        if (lines.at(-1)) lines.push('');
        while (measure(word) > WIDE) {
            let letters = [...word], n = letters.length - 1;
            while (n > 1 && measure(letters.slice(0, n).join('')) > WIDE) n--;
            lines[lines.length - 1] = letters.slice(0, n).join('');
            lines.push('');
            word = letters.slice(n).join('');
        }
        lines[lines.length - 1] = word;
    }
    return lines;
}

// Works out how large each family is, from the youngest up, and where the children stand in it.
function place(nodes, price) {
    for (const node of [...nodes].reverse()) {
        const { kids } = node;
        if (!kids.length) {
            Object.assign(node, { w: WIDE, h: node.tall, mid: WIDE / 2, rows: [] });
            continue;
        }
        const all = kids.reduce((sum, kid) => sum + kid.w + GAP, -GAP);
        const widest = Math.max(...kids.map((kid) => kid.w));
        let best = null;
        for (let n = 1; n <= Math.min(kids.length, 40); n++) {
            const room = n === 1 ? all : Math.max(widest, (all / n) * 1.08);
            const rows = [[]];
            let used = 0;
            for (const kid of kids) {
                if (rows.at(-1).length && used + kid.w > room + 0.5) {
                    rows.push([]);
                    used = 0;
                }
                rows.at(-1).push(kid);
                used += kid.w + GAP;
            }
            const w = Math.max(...rows.map((row) => row.reduce((sum, kid) => sum + kid.w + GAP, -GAP))) + (rows.length > 1 ? TRUNK : 0);
            const h = node.tall + rows.reduce((sum, row) => sum + ROW + Math.max(...row.map((kid) => kid.h)), 0);
            const cost = price(w, h);
            if (!best || cost < best.cost) best = { rows, w, h, cost };
            if (n === 1 && w <= 6 * WIDE) break;
            if (n === kids.length || widest === WIDE) continue;
            // The same number of columns, each filled from the top.
            const room2 = (kids.reduce((sum, kid) => sum + ROW + kid.h, 0) / n) * 1.08, tallest = Math.max(...kids.map((kid) => ROW + kid.h));
            const columns = [[]];
            let down = 0;
            for (const kid of kids) {
                if (columns.at(-1).length && down + ROW + kid.h > Math.max(room2, tallest) + 0.5) {
                    columns.push([]);
                    down = 0;
                }
                columns.at(-1).push(kid);
                down += ROW + kid.h;
            }
            const size = {
                w: columns.reduce((sum, column) => sum + TRUNK + Math.max(...column.map((kid) => kid.w)) + GAP, -GAP),
                h: node.tall + Math.max(...columns.map((column) => column.reduce((sum, kid) => sum + ROW + kid.h, 0))),
            };
            const cost2 = price(size.w, size.h);
            if (cost2 < best.cost) best = { rows: [], columns, ...size, cost: cost2 };
        }
        Object.assign(node, { rows: best.rows, columns: best.columns, w: Math.max(best.w, WIDE), h: best.h });
        if (best.columns) {
            let x = 0;
            for (const column of best.columns) {
                let y = node.tall + ROW;
                for (const kid of column) {
                    Object.assign(kid, { dx: x + TRUNK, dy: y });
                    y += kid.h + ROW;
                }
                x += TRUNK + Math.max(...column.map((kid) => kid.w)) + GAP;
            }
            const last = best.columns.at(-1)[0];
            node.mid = Math.max(WIDE / 2, (TRUNK / 4 + last.dx + last.mid) / 2);
            continue;
        }
        // Where each child stands within this family, and this person above the first row.
        const shift = best.rows.length > 1 ? TRUNK : 0;
        let y = node.tall + ROW;
        for (const row of best.rows) {
            let x = shift + (best.rows.length > 1 ? 0 : (node.w - best.w) / 2);
            for (const kid of row) {
                Object.assign(kid, { dx: x, dy: y });
                x += kid.w + GAP;
            }
            y += ROW + Math.max(...row.map((kid) => kid.h));
        }
        const first = best.rows[0];
        node.mid = Math.min(node.w - WIDE / 2, Math.max(WIDE / 2, (first[0].dx + first[0].mid + first.at(-1).dx + first.at(-1).mid) / 2));
    }
}

/**
 * Finds a place for everyone. Few children stand in one row. Many, or large families, are put into several rows, so that
 * the whole becomes about as high as it is wide and not a ribbon. A line beside the rows then leads down to each of them.
 * Families of very different sizes waste less room in columns, so that is tried as well. Nobody changes places with a brother or sister.
 */
export function arrange(people, depth, measure, line, mirrored) {
    const nodes = [];
    const at = new Map();
    people.forEach(([number, parent, name, figure, children], i) => {
        const above = at.get(parent);
        if (parent >= 0 && (!above || above.level + 1 >= depth)) return;
        const node = { number, name, figure, children, level: above ? above.level + 1 : 0, above, kids: [], lines: fold(name, measure) };
        node.tall = FACE + 6 + node.lines.length * line;
        above?.kids.push(node);
        at.set(i, node);
        nodes.push(node);
    });

    // What is best for one family is not always best for all of them together. So a few ways are tried, and the smallest is taken.
    const [top] = nodes;
    const cost = (w, h, shape, strict) => w * h * (1 + strict * Math.abs(Math.log(w / h / shape)));
    const ways = [[0.8, 0.1], [0.8, 0.2], [1.8, 0.2], [1.2, 0.2], [1.8, 0.4], [1.2, 0.8]].map(([shape, strict]) => (w, h) => cost(w, h, shape, strict));
    const sizes = ways.map((way) => {
        place(nodes, way);
        return cost(top.w, top.h, 1.2, 0.5);
    });
    place(nodes, ways[sizes.indexOf(Math.min(...sizes))]);

    const flip = (x) => (mirrored ? top.w - x : x);
    const lines = [];
    const draw = (...points) => lines.push(points.map(([x, y]) => [flip(x), y]));
    for (const node of nodes) {
        node.left = node.above ? node.above.left + node.dx : 0;
        node.y = node.above ? node.above.y + node.dy : 0;
    }
    for (const node of nodes) {
        const x = node.left + node.mid;
        node.x = flip(x);
        if (node.columns) {
            const bus = node.y + node.tall + ROW / 2, starts = node.columns.map((column) => column[0].left - TRUNK * 0.75);
            draw([x, node.y + node.tall + 2], [x, bus]);
            draw([Math.min(x, starts[0]), bus], [Math.max(x, starts.at(-1)), bus]);
            node.columns.forEach((column, n) => {
                draw([starts[n], bus], [starts[n], column.at(-1).y - ROW / 2]);
                for (const kid of column) draw([starts[n], kid.y - ROW / 2], [kid.left + kid.mid, kid.y - ROW / 2], [kid.left + kid.mid, kid.y - 2]);
            });
        }
        node.rows.forEach((row, n) => {
            const bus = node.y + row[0].dy - ROW / 2;
            const ends = row.map((kid) => kid.left + kid.mid);
            const trunk = node.left + TRUNK / 4;
            if (!n) draw([x, node.y + node.tall + 2], [x, bus]);
            const from = Math.min(...ends, n ? trunk : x, node.rows.length > 1 ? trunk : x), to = Math.max(...ends, n ? trunk : x);
            if (to > from) draw([from, bus], [to, bus]);
            ends.forEach((end) => draw([end, bus], [end, bus + ROW / 2 - 2]));
        });
        if (node.rows.length > 1) draw([node.left + TRUNK / 4, node.y + node.rows[0][0].dy - ROW / 2], [node.left + TRUNK / 4, node.y + node.rows.at(-1)[0].dy - ROW / 2]);
    }
    return { nodes, lines, w: top.w, h: top.h, levels: Math.max(...nodes.map((node) => node.level)) + 1 };
}

/** A PDF of one page that holds pictures, each with its place on the page in points from the bottom left. */
export function pdf(width, height, tiles, title) {
    const text = new TextEncoder();
    const parts = [];
    const places = [];
    let length = 0;
    const add = (part) => {
        const bytes = typeof part === 'string' ? text.encode(part) : part;
        parts.push(bytes);
        length += bytes.length;
    };
    const thing = (head, body) => {
        places.push(length);
        add(`${places.length} 0 obj\n`);
        if (body) {
            add(`<<${head}/Length ${body.length}>>\nstream\n`);
            add(body);
            add('\nendstream');
        } else add(`<<${head}>>`);
        add('\nendobj\n');
    };
    const n = (value) => value.toFixed(3);
    const utf16 = [...`\uFEFF${title}`].flatMap((letter) => [...Array(letter.length).keys()].map((i) => letter.charCodeAt(i).toString(16).padStart(4, '0'))).join('');
    add('%PDF-1.4\n');
    thing('/Type/Catalog/Pages 2 0 R/ViewerPreferences<</DisplayDocTitle true>>');
    thing('/Type/Pages/Kids[3 0 R]/Count 1');
    thing(`/Type/Page/Parent 2 0 R/MediaBox[0 0 ${n(width)} ${n(height)}]/Contents 4 0 R/Resources<</XObject<<${tiles.map((_, i) => `/T${i} ${i + 6} 0 R`).join('')}>>>>`);
    thing('', text.encode(tiles.map((tile, i) => `q ${n(tile.w)} 0 0 ${n(tile.h)} ${n(tile.x)} ${n(tile.y)} cm /T${i} Do Q`).join('\n')));
    thing(`/Title<${utf16}>`);
    for (const tile of tiles) thing(`/Type/XObject/Subtype/Image/Width ${tile.pixels[0]}/Height ${tile.pixels[1]}/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode`, tile.jpeg);
    const end = length;
    add(`xref\n0 ${places.length + 1}\n0000000000 65535 f \n${places.map((place) => `${String(place).padStart(10, '0')} 00000 n \n`).join('')}`);
    add(`trailer\n<</Size ${places.length + 1}/Root 1 0 R/Info 5 0 R>>\nstartxref\n${end}\n%%EOF\n`);
    return parts;
}

/** The smallest paper on which the names can still be read, and A0 when they are too small on every one. */
export function paperFor(w, h) {
    for (const [name, short, long] of PAPERS) {
        const [wide, high] = w > h ? [long, short] : [short, long];
        const scale = Math.min((wide - 40) / w, (high - 40) / h, 0.9);
        if (scale >= 0.46 || name === 'A0') return { name, wide, high, scale, readable: scale >= 0.3 };
    }
}

const blobOf = (canvas, type, quality) => new Promise((done, fail) => canvas.toBlob((blob) => (blob ? done(blob) : fail(new Error('too large'))), type, quality));
const sheetOf = (width, height) => Object.assign(document.createElement('canvas'), { width, height });

export default (words) => {
    // Kept outside the data of Alpine, which would watch every one of thousands of people.
    let people, tree, paths, off, size, box = { w: 0, h: 0 }, view = { x: 0, y: 0, scale: 1 }, fitted = true, waiting = 0, screen, font, letter, line, rtl;

    return {
        ...keeps(words),
        depth: 1,
        deepest: 1,
        summary: '',
        tiny: false,
        sheet: false,
        making: false,
        preview: '',
        paper: '',
        one: null,
        get weight() {
            return this.file ? `${Math.max(0.1, this.file.size / 1048576).toFixed(1)} MB` : '';
        },
        async init() {
            people = JSON.parse(this.$refs.people.textContent);
            const levels = [];
            people.forEach(([, parent], i) => { levels[i] = parent < 0 ? 1 : levels[parent] + 1; });
            this.deepest = this.depth = levels.reduce((most, level) => Math.max(most, level), 1);
            off = new AbortController();
            rtl = document.dir === 'rtl' || document.documentElement.dir === 'rtl';
            font = getComputedStyle(this.$root).fontFamily;
            [letter, line] = document.documentElement.lang === 'ha-Arab' ? [18, 26] : [13, 17];
            this.listen();
            size = new ResizeObserver(() => this.measure());
            size.observe(this.$refs.box);
            const colors = matchMedia('(prefers-color-scheme: dark)');
            colors.addEventListener('change', () => { screen = null; this.draw(); }, { signal: off.signal });
            // The names are measured, so their letters have to be here first. Only the kinds of letters in the names are fetched.
            const letters = [...new Set(people.map((row) => row[2]).join('') + words.title + words.about)].join('');
            await Promise.race([Promise.all([600, 700].map((weight) => document.fonts.load(`${weight} ${letter}px ${font}`, letters))).catch(() => {}), new Promise((done) => setTimeout(done, 4000))]);
            if (off.signal.aborted) return;
            this.change();
        },
        destroy() {
            off?.abort();
            size?.disconnect();
            cancelAnimationFrame(waiting);
            if (this.preview) URL.revokeObjectURL(this.preview);
        },
        change() {
            const pen = sheetOf(1, 1).getContext('2d');
            pen.font = `600 ${letter}px ${font}`;
            tree = arrange(people, this.depth, (text) => pen.measureText(text).width, line, rtl);
            paths = new Path2D();
            for (const points of tree.lines) points.forEach(([x, y], i) => (i ? paths.lineTo(x, y) : paths.moveTo(x, y)));
            this.summary = words.size.replace(':people', tree.nodes.length).replace(':generations', tree.levels);
            this.tiny = Math.min(2, Math.sqrt(PICTURE / (tree.w * tree.h))) * letter < 11;
            this.forget();
            this.choose(null);
            this.fit();
        },
        forget() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            Object.assign(this, { file: null, preview: '', paper: '', told: '', wrong: '' });
        },

        // Looking around.
        measure() {
            const { clientWidth: w, clientHeight: h } = this.$refs.box;
            if (!w || (w === box.w && h === box.h)) return;
            const middle = { x: view.x + box.w / 2 / view.scale, y: view.y + box.h / 2 / view.scale };
            box = { w, h };
            const sharp = Math.min(3, devicePixelRatio || 1);
            Object.assign(this.$refs.canvas, { width: Math.round(w * sharp), height: Math.round(h * sharp) });
            if (!tree) return;
            if (fitted) return this.fit();
            Object.assign(view, { x: middle.x - w / 2 / view.scale, y: middle.y - h / 2 / view.scale });
            this.draw(true);
        },
        whole: () => Math.min(1.4, (box.w - 32) / tree.w, (box.h - 32) / tree.h),
        fit(slowly = false) {
            if (!tree || !box.w) return;
            const scale = this.whole();
            fitted = true;
            this.go({ scale, x: tree.w / 2 - box.w / 2 / scale, y: tree.h / 2 - box.h / 2 / scale }, slowly);
        },
        // The point on the screen under the fingers or the mouse stays where it is.
        zoom(by, at = null, slowly = !at) {
            if (!tree) return;
            at ??= { x: box.w / 2, y: box.h / 2 };
            const scale = Math.min(3, Math.max(Math.min(this.whole() * 0.7, 0.5), view.scale * by));
            fitted = false;
            this.go({ scale, x: view.x + at.x / view.scale - at.x / scale, y: view.y + at.y / view.scale - at.y / scale }, slowly);
        },
        move(x, y) {
            fitted = false;
            this.go({ ...view, x: view.x - x / view.scale, y: view.y - y / view.scale });
        },
        go(to, slowly = false) {
            // Some of the family always stays in sight.
            const keep = (at, room, all) => Math.min(all - room * 0.25, Math.max(-room * 0.75, at));
            to.x = keep(to.x, box.w / to.scale, tree.w);
            to.y = keep(to.y, box.h / to.scale, tree.h);
            cancelAnimationFrame(waiting);
            waiting = 0;
            if (!slowly || matchMedia('(prefers-reduced-motion: reduce)').matches) {
                view = to;
                return this.draw();
            }
            const from = { ...view }, began = performance.now();
            const step = (now) => {
                const part = Math.min(1, Math.max(0, now - began) / 220), eased = 1 - (1 - part) ** 3;
                const scale = from.scale * (to.scale / from.scale) ** eased;
                // Moves with the zoom, so that the middle does not swing.
                const way = Math.abs(to.scale - from.scale) < 1e-9 ? eased : (1 / from.scale - 1 / scale) / (1 / from.scale - 1 / to.scale);
                view = part === 1 ? to : { scale, x: from.x + (to.x - from.x) * way, y: from.y + (to.y - from.y) * way };
                this.draw(true);
                waiting = part < 1 ? requestAnimationFrame(step) : 0;
            };
            waiting = requestAnimationFrame(step);
        },
        listen() {
            const { canvas } = this.$refs, fingers = new Map();
            const on = (event, what, options = {}) => canvas.addEventListener(event, what, { signal: off.signal, ...options });
            const spot = (event) => { const edge = canvas.getBoundingClientRect(); return { x: event.clientX - edge.left, y: event.clientY - edge.top }; };
            const grip = () => {
                const [a, b] = [...fingers.values()];
                return b ? { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, apart: Math.max(20, Math.hypot(a.x - b.x, a.y - b.y)) } : { ...a, apart: 0 };
            };
            let still = null;
            on('pointerdown', (event) => {
                if (event.button || !tree) return;
                canvas.setPointerCapture(event.pointerId);
                fingers.set(event.pointerId, spot(event));
                still = fingers.size === 1 ? spot(event) : null;
            });
            on('pointermove', (event) => {
                if (!fingers.has(event.pointerId)) return;
                const now = spot(event);
                if (still && Math.hypot(now.x - still.x, now.y - still.y) < 8) return;
                const before = grip();
                still = null;
                fingers.set(event.pointerId, now);
                const after = grip();
                this.move(after.x - before.x, after.y - before.y);
                if (after.apart && before.apart) this.zoom(after.apart / before.apart, after);
            });
            on('pointerup', (event) => {
                if (fingers.delete(event.pointerId) && still) this.choose(this.under(still));
                still = null;
            });
            on('pointercancel', (event) => { fingers.delete(event.pointerId); still = null; });
            on('wheel', (event) => {
                if (!tree) return;
                event.preventDefault();
                const turn = event.deltaY * (event.deltaMode ? 30 : 1);
                this.zoom(Math.exp(-Math.max(-120, Math.min(120, turn)) * (event.ctrlKey ? 0.01 : 0.002)), spot(event));
            }, { passive: false });
            on('dblclick', (event) => tree && this.zoom(2, spot(event), true));
            on('keydown', (event) => {
                if (!tree || event.ctrlKey || event.metaKey || event.altKey) return;
                const what = { ArrowLeft: () => this.move(60, 0), ArrowRight: () => this.move(-60, 0), ArrowUp: () => this.move(0, 60), ArrowDown: () => this.move(0, -60), '+': () => this.zoom(1.5), '=': () => this.zoom(1.5), '-': () => this.zoom(1 / 1.5), 0: () => this.fit(true), Escape: () => this.choose(null) }[event.key];
                if (!what) return;
                event.preventDefault();
                what();
            });
        },
        under({ x, y }) {
            const at = { x: view.x + x / view.scale, y: view.y + y / view.scale }, slack = 10 / view.scale;
            let best = null, least = Infinity;
            for (const node of tree.nodes) {
                const far = Math.max(Math.abs(at.x - node.x) - WIDE / 2, node.y - at.y, at.y - node.y - node.tall, 0);
                if (far < least) [best, least] = [node, far];
            }
            return least <= slack ? best : null;
        },
        choose(node) {
            this.one = node && { number: node.number, name: node.name, page: words.person.replace('000', node.number), family: node.children && node !== tree.nodes[0] ? words.family.replace('000', node.number) : '' };
            this.draw();
        },

        // Drawing.
        paint(light) {
            const { paint } = this.$refs, root = document.documentElement.style;
            // The colours of app.css are worked out at the top of the page, so the whole page is light for the moment in which they are read.
            const force = light ? { 'color-scheme': 'light', '--lightningcss-light': 'initial', '--lightningcss-dark': ' ' } : {};
            for (const name in force) root.setProperty(name, force[name]);
            const colors = Object.fromEntries([...paint.querySelectorAll('[data-color]')].map((part) => [part.dataset.color, getComputedStyle(part).color]));
            const figures = Object.fromEntries([...paint.querySelectorAll('[data-figure]')].map((part) => {
                const image = sheetOf(FACE * 4, FACE * 4), pen = image.getContext('2d');
                pen.scale(image.width / 48, image.width / 48);
                pen.beginPath();
                pen.arc(24, 24, 24, 0, 7);
                pen.clip();
                pen.fillStyle = colors.tint;
                pen.fillRect(0, 0, 48, 48);
                for (const shape of part.querySelectorAll('svg > *')) {
                    const number = (name) => Number(shape.getAttribute(name));
                    const path = new Path2D(shape.getAttribute('d') ?? undefined);
                    if (!shape.hasAttribute('d')) path.ellipse(number('cx'), number('cy'), number('r') || number('rx'), number('r') || number('ry'), 0, 0, 7);
                    pen.fillStyle = getComputedStyle(shape).fill;
                    pen.fill(path);
                }
                return [part.dataset.figure, image];
            }));
            for (const name in force) root.removeProperty(name);
            return { ...colors, figures };
        },
        draw(now = false) {
            if (!tree || !box.w || off.signal.aborted) return;
            if (!now) {
                waiting ||= requestAnimationFrame(() => { waiting = 0; this.draw(true); });
                return;
            }
            screen ??= this.paint(false);
            const { canvas } = this.$refs, pen = canvas.getContext('2d'), sharp = canvas.width / box.w;
            pen.setTransform(1, 0, 0, 1, 0, 0);
            pen.fillStyle = screen.page;
            pen.fillRect(0, 0, canvas.width, canvas.height);
            pen.setTransform(sharp * view.scale, 0, 0, sharp * view.scale, -view.x * view.scale * sharp, -view.y * view.scale * sharp);
            this.family(pen, screen, { x: view.x, y: view.y, w: box.w / view.scale, h: box.h / view.scale }, view.scale, true);
            if (view.scale * letter < 8) {
                pen.setTransform(sharp, 0, 0, sharp, 0, 0);
                this.signs(pen);
            }
        },
        // Draws what lies within a part of the family. "scale" says how large it will be seen.
        family(pen, paint, part, scale, screened) {
            pen.lineWidth = Math.max(1.6, 0.7 / scale);
            pen.lineJoin = pen.lineCap = 'round';
            pen.strokeStyle = paint.clay;
            pen.stroke(paths);
            pen.textAlign = 'center';
            pen.textBaseline = 'middle';
            pen.direction = rtl ? 'rtl' : 'ltr';
            const names = !screened || scale * letter >= 4;
            for (const node of tree.nodes) {
                if (node.x + WIDE < part.x || node.x - WIDE > part.x + part.w || node.y + node.tall < part.y || node.y - 10 > part.y + part.h) continue;
                const middle = node.y + FACE / 2;
                if (screened && (words.marks.includes(node.number) || node.number === this.one?.number)) {
                    pen.fillStyle = paint.hot;
                    pen.beginPath();
                    pen.arc(node.x, middle, FACE / 2 + Math.max(3.5, 2.5 / scale), 0, 7);
                    pen.fill();
                }
                if (screened && scale < 0.2) {
                    pen.fillStyle = node.kids.length ? paint.teal : paint.soft;
                    pen.beginPath();
                    pen.arc(node.x, middle, FACE / 2, 0, 7);
                    pen.fill();
                } else pen.drawImage(paint.figures[node.figure] ?? paint.figures[''], node.x - FACE / 2, node.y, FACE, FACE);
                if (!names) continue;
                const left = node.children - node.kids.length;
                if (left) {
                    const x = node.x + (rtl ? -1 : 1) * (FACE / 2 - 2), y = node.y + FACE - 6;
                    pen.font = `700 11px ${font}`;
                    const w = Math.max(18, pen.measureText(left).width + 9);
                    pen.fillStyle = paint.teal;
                    pen.beginPath();
                    pen.roundRect(x - w / 2, y - 9, w, 18, 9);
                    pen.fill();
                    pen.fillStyle = '#fff';
                    pen.fillText(left, x, y + 0.5);
                }
                pen.fillStyle = paint.ink;
                pen.font = `600 ${letter}px ${font}`;
                node.lines.forEach((text, i) => pen.fillText(text, node.x, node.y + FACE + 5 + line * (i + 0.5)));
            }
        },
        // From far away the names are too small. Those with the largest families then get a sign that can be read.
        signs(pen) {
            const taken = [];
            pen.font = `600 ${letter}px ${font}`;
            for (const node of tree.nodes) {
                if (taken.length > 60) break;
                if (!node.kids.length || (node.level && node.w * view.scale < 70)) continue;
                const x = (node.x - view.x) * view.scale, y = (node.y + (view.scale < 0.2 ? FACE / 2 : FACE + 5 + line / 2) - view.y) * view.scale;
                const w = pen.measureText(node.name).width + 14, h = line + 5;
                const at = { left: Math.min(Math.max(x - w / 2, 2), Math.max(2, box.w - w - 2)), top: y - h / 2 };
                if (x < 0 || x > box.w || y < 0 || y > box.h || w > box.w * 0.7) continue;
                if (taken.some((one) => at.left < one.left + one.w + 3 && one.left < at.left + w + 3 && at.top < one.top + h + 2 && one.top < at.top + h + 2)) continue;
                taken.push({ ...at, w });
                pen.fillStyle = screen.page;
                pen.strokeStyle = node.number === this.one?.number ? screen.hot : screen.teal;
                pen.lineWidth = 1.5;
                pen.beginPath();
                pen.roundRect(at.left, at.top, w, h, h / 2);
                pen.fill();
                pen.stroke();
                pen.fillStyle = screen.ink;
                pen.fillText(node.name, at.left + w / 2, y + 0.5);
            }
        },

        // The picture and the PDF: always on white, with the name of the family above, and without the mark of the reader.
        frame() {
            const grow = Math.min(9, Math.max(1, Math.max(tree.w, tree.h) / 1100));
            const pen = sheetOf(1, 1).getContext('2d');
            const counts = `${this.summary} ${words.day}`;
            const note = tree.nodes.some((node) => node.children > node.kids.length) ? words.more : '';
            const texts = [[words.title, 700, 30], [words.about, 600, 17], [counts, 600, 12]].map(([text, weight, high]) => {
                pen.font = `${weight} ${high * grow}px ${font}`;
                return { text, font: pen.font, high: high * grow * 1.55, w: pen.measureText(text).width };
            });
            pen.font = `600 ${11 * grow}px ${font}`;
            const under = { text: note, font: pen.font, w: pen.measureText(note).width };
            // A long text is drawn smaller rather than making the picture wider.
            const inner = Math.max(tree.w, 420);
            const head = texts.reduce((sum, text) => sum + text.high, 0) + 18 * grow;
            return { texts, under, inner, grow, head, w: inner + 2 * AROUND, h: 2 * AROUND + head + tree.h + (note ? 30 * grow : 0) };
        },
        sheetPart(paint, frame, part, scale) {
            const canvas = sheetOf(Math.round(part.w * scale), Math.round(part.h * scale)), pen = canvas.getContext('2d', { alpha: false });
            if (!pen) throw new Error('too large');
            pen.fillStyle = '#fff';
            pen.fillRect(0, 0, canvas.width, canvas.height);
            pen.setTransform(scale, 0, 0, scale, -part.x * scale, -part.y * scale);
            pen.textAlign = 'center';
            pen.textBaseline = 'middle';
            pen.direction = rtl ? 'rtl' : 'ltr';
            let y = AROUND;
            frame.texts.forEach((text, i) => {
                pen.font = text.font;
                pen.fillStyle = [paint.teal, paint.ink, paint.soft][i];
                pen.fillText(text.text, frame.w / 2, y + text.high / 2, frame.inner);
                y += text.high;
            });
            if (frame.under.text) {
                pen.font = frame.under.font;
                pen.fillStyle = paint.soft;
                pen.fillText(frame.under.text, frame.w / 2, frame.h - AROUND / 2 - 8 * frame.grow, frame.inner);
            }
            const left = (frame.w - tree.w) / 2, top = AROUND + frame.head;
            pen.translate(left, top);
            this.family(pen, paint, { x: part.x - left, y: part.y - top, w: part.w, h: part.h }, 1, false);
            return canvas;
        },
        async make(kind) {
            if (this.making || !tree) return;
            this.forget();
            this.making = true;
            // Lets the page say so first.
            await new Promise((done) => setTimeout(done, 60));
            try {
                const paint = this.paint(true), frame = this.frame();
                const made = kind === 'pdf' ? await this.makePdf(paint, frame) : await this.makePicture(paint, frame);
                if (off.signal.aborted) return;
                this.sharing = this.mayShare(made.type);
                if (kind === 'pdf') this.paper = made.paper;
                else this.preview = URL.createObjectURL(made.file);
                this.file = made.file;
            } catch {
                this.wrong = words.heavy;
            }
            this.making = false;
        },
        async makePicture(paint, frame) {
            let scale = Math.min(2, Math.sqrt(PICTURE / (frame.w * frame.h)), 8000 / Math.max(frame.w, frame.h));
            for (let tries = 0; ; tries++) {
                try {
                    const canvas = this.sheetPart(paint, frame, { x: 0, y: 0, w: frame.w, h: frame.h }, scale);
                    const blob = await blobOf(canvas, 'image/png');
                    canvas.width = canvas.height = 0; // an iPhone gives the memory back only then
                    return { type: 'image/png', file: new File([blob], `${words.file}.png`, { type: 'image/png' }) };
                } catch (error) {
                    if (tries > 1) throw error;
                    scale /= 1.5; // an old phone with little memory
                }
            }
        },
        // In squares, because one canvas cannot hold a large family sharply enough.
        async makePdf(paint, frame) {
            const paper = paperFor(frame.w, frame.h), scale = Math.min(2.5, Math.sqrt(45e6 / (frame.w * frame.h))), step = 2000 / scale;
            const left = (paper.wide - frame.w * paper.scale) / 2, top = (paper.high - frame.h * paper.scale) / 2;
            const tiles = [];
            for (let y = 0; y < frame.h; y += step) {
                for (let x = 0; x < frame.w; x += step) {
                    // Each reaches a little over the next one, or a thin line would show between them.
                    const w = Math.min(step + 2 / scale, frame.w - x), h = Math.min(step + 2 / scale, frame.h - y);
                    const canvas = this.sheetPart(paint, frame, { x, y, w, h }, scale);
                    const pixels = [canvas.width, canvas.height];
                    const jpeg = new Uint8Array(await (await blobOf(canvas, 'image/jpeg', 0.88)).arrayBuffer());
                    canvas.width = canvas.height = 0;
                    if (off.signal.aborted) throw new Error('left');
                    tiles.push({ jpeg, pixels, x: left + x * paper.scale, y: paper.high - top - (y + h) * paper.scale, w: w * paper.scale, h: h * paper.scale });
                }
            }
            const file = new File(pdf(paper.wide, paper.high, tiles, `${words.title}, ${words.about}`), `${words.file}.pdf`, { type: 'application/pdf' });
            return { type: file.type, file, paper: paper.readable ? words.paper.replace(':size', paper.name) : '' };
        },
    };
};
