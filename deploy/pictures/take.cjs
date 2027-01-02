// Walks through the steps of the How to page and saves a picture for each, with a numbered frame around what to use.
// A picture is named after the topic and the step below which it is shown: invite-2 belongs to step 2 of the topic "invite".
const { chromium } = require('playwright');
const [, , site, language, folder] = process.argv;

(async () => {
    const browser = await chromium.launch();
    const open = async (email) => {
        const context = await browser.newContext({ viewport: { width: 480, height: 900 }, deviceScaleFactor: 2, colorScheme: 'light', reducedMotion: 'reduce' });
        const page = await context.newPage();
        page.on('pageerror', (e) => { throw e; });
        await page.goto(site + '/login');
        if (email) {
            await page.fill('[name=email]', email);
            await page.fill('[name=password]', 'password');
            await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('main button.button')]);
        }
        await page.click('header button[aria-controls=menu]');
        await Promise.all([page.waitForEvent('load'), page.click(`header button[lang="${language}"]`)]);
        return page;
    };
    const go = (page, path) => page.goto(site + path, { waitUntil: 'networkidle' });
    const still = (page) => page.waitForTimeout(150).then(() => page.waitForLoadState('networkidle')).then(() => page.waitForTimeout(700));

    // marks: [number, what to frame, ...]. also: what else has to be in the picture.
    const shot = async (page, name, marks, also = []) => {
        await still(page);
        await page.addStyleTag({ content: '[x-data^=teller] { display: none !important }' }); // the message "Done" would cover the page
        const box = async (what) => {
            const locator = typeof what === 'string' ? page.locator(what) : what;
            return locator.first().evaluate((el) => { const b = el.getBoundingClientRect(); return { x: b.x + scrollX, y: b.y + scrollY, w: b.width, h: b.height }; });
        };
        const frames = [];
        for (const [number, ...parts] of marks) {
            const all = await Promise.all(parts.map(box));
            const x = Math.min(...all.map((b) => b.x)), y = Math.min(...all.map((b) => b.y));
            frames.push({ number, x, y, w: Math.max(...all.map((b) => b.x + b.w)) - x, h: Math.max(...all.map((b) => b.y + b.h)) - y });
        }
        const around = [...frames, ...(await Promise.all(also.map(box)))];
        await page.evaluate(({ frames, site }) => {
            document.activeElement?.blur();
            const words = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
            while (words.nextNode()) words.currentNode.data = words.currentNode.data.replaceAll(site, 'https://example.com').replace(/^development$/, 'v2027.01.08.41');
            for (const area of document.querySelectorAll('textarea')) area.value = area.value.replaceAll(site, 'https://example.com');
            const layer = document.body.appendChild(document.createElement('div'));
            layer.id = 'marks';
            for (const f of frames) {
                const gap = 7, start = document.dir === 'rtl' ? Math.min(f.x + f.w + gap - 17, innerWidth - 36) : Math.max(f.x - gap - 17, 2);
                layer.insertAdjacentHTML('beforeend', `<div style="position:absolute;z-index:98;pointer-events:none;left:${f.x - gap}px;top:${f.y - gap}px;width:${f.w + 2 * gap}px;height:${f.h + 2 * gap}px;border:4px solid #c4204b;border-radius:14px;box-shadow:0 0 0 3px #fff,0 0 0 9px #c4204b40"></div>
                    <div dir="ltr" style="position:absolute;z-index:99;left:${start}px;top:${f.y - gap - 27}px;width:34px;height:34px;border-radius:50%;background:#0a6766;color:#fff;border:3px solid #fff;box-shadow:0 1px 5px #0006;font:700 17px/28px 'Noto Sans',sans-serif;text-align:center">${f.number}</div>`);
            }
        }, { frames, site });
        const top = Math.max(0, Math.min(...around.map((b) => b.y)) - 46), bottom = Math.max(...around.map((b) => b.y + b.h)) + 28;
        await page.screenshot({ path: `${folder}/${name}.png`, fullPage: true, clip: { x: 0, y: top, width: 480, height: bottom - top }, style: 'header, footer, .app-tabs, .helper-corner { visibility: hidden; } header { position: static !important; }' });
        await page.evaluate(() => document.getElementById('marks').remove());
    };
    const find = async (page, field, name) => { await field.fill(name); await page.locator('main ul.absolute li button').first().waitFor(); };
    const pick = async (page, field, name) => { await find(page, field, name); await page.locator('main ul.absolute li button').first().click(); await still(page); };
    const picker = (inside) => inside.locator('input[type=search]');
    const has = (page, selector, inner) => page.locator(selector).filter({ has: page.locator(inner) }).last();

    const custodian = await open('murtala@example.com');
    let page = custodian;
    await go(page, '/people');
    await page.fill('#search', "Ma'aruf Idris");
    await shot(page, 'invite-1', [[1, 'label[for=search]', '#search', 'main li >> nth=0']], ['h1']);
    await go(page, '/people/68');
    await page.fill('#email', 'maaruf@example.com');
    await shot(page, 'invite-2', [[2, 'form[wire\\:submit=invite]']], [has(page, 'section.card', 'form[wire\\:submit=invite]')]);
    await shot(page, 'hide-1', [[1, 'button[wire\\:click^=setHidden]']], [has(page, 'section.card', 'button[wire\\:click^=setHidden]')]);
    await page.click('form[wire\\:submit=invite] .button');
    const message = page.locator('#invitation-message'), buttons = page.locator('main a[href^="https://wa.me/"]');
    await message.waitFor();
    const address = (await message.inputValue()).match(/https?:\S+/)[0];
    await shot(page, 'invite-3', [[3, buttons]], ['label[for=invitation-language]', buttons.locator('xpath=../..')]);

    const guest = await open();
    await guest.goto(address, { waitUntil: 'networkidle' });
    await guest.fill('#email', 'maaruf@example.com');
    await guest.fill('#password', 'invented-password');
    await guest.fill('#password_confirmation', 'invented-password');
    await guest.selectOption('#employment', 'employed');
    await guest.check('main input[type=checkbox]');
    await shot(guest, 'invite-4', [[4, 'form[wire\\:submit=accept]']], ['h1']);
    await go(guest, '/login');
    await shot(guest, 'password-1', [[1, 'main a[href$="/forgot-password"]']], ['h1']);
    await go(guest, '/reset-password/example?email=maaruf@example.com');
    await guest.fill('#password', 'invented-password');
    await guest.fill('#password_confirmation', 'invented-password');
    await shot(guest, 'password-2', [[2, has(guest, 'main div', '#password'), '#password_confirmation', 'main form .button']], ['h1']);

    await go(page, '/requests');
    const claim = page.locator('main li.panel').first(), change = page.locator('main li.panel').last();
    await shot(page, 'let-in-1', [[1, claim.locator('dl')]], [claim.locator('h3')]);
    await find(page, picker(claim), 'Khalifa Idris');
    await shot(page, 'let-in-2', [[2, claim.locator('label').first(), claim.locator('ul.absolute')]]);
    await claim.locator('ul.absolute button').first().click();
    await shot(page, 'let-in-4', [[3, claim.locator('.button')], [4, claim.locator('form')]], [claim.locator('label').first()]);
    await shot(page, 'missing-3', [[3, change.locator('.button').first()]], [change]);
    await shot(page, 'correct-1', [[1, change.locator('> div').first()]], [change.locator('> div').first()]);
    await shot(page, 'correct-4', [[2, change.locator('.button')], [3, change.locator('form')], [4, change.locator('button[wire\\:click^=passOn]')]]);

    await go(page, '/people/7');
    await shot(page, 'missing-1', [[1, 'main a[href$="/suggest"]']], ['main h1']);
    await go(page, '/people/7/suggest');
    await page.selectOption('#kind', 'child');
    await page.locator('main form ol li input').waitFor();
    await page.fill('main form ol li input', 'Bashir');
    await page.selectOption('main form ol li select', 'm');
    await shot(page, 'missing-2', [[2, 'main form label[for=kind]', '#kind', 'main form ol', 'main form > .button-plain', 'main form > .button']], ['main form']);

    page = await open('zainab@example.com');
    await go(page, '/people');
    await page.fill('#search', 'Hamza Amina');
    await still(page);
    await shot(page, 'find-1', [[1, 'label[for=search]', '#search', 'main li >> nth=0']], ['h1']);
    await go(page, '/people/67');
    await shot(page, 'find-3', [[2, 'main a.button[href*="/tree"]'], [3, 'main a[href*="/related"]']], ['main h1', 'main a[href$="/suggest"]']);
    await shot(page, 'suggest-1', [[1, 'main a[href$="/suggest"]']], ['main h1']);
    await go(page, '/people/67/suggest');
    await page.fill('#name', 'Aliyu Haidar');
    await shot(page, 'suggest-3', [[2, 'main label[for=kind]', '#kind', '#note'], [3, 'main form > .button']], ['main form']);
    await go(page, '/me');
    const phone = page.locator('main form > div').filter({ has: page.locator('[id="profile.phone"]') });
    await page.fill('[id="profile.phone"]', '0800 000 0000');
    await shot(page, 'profile-2', [[1, 'label[for="profile.phone"]', '[id="profile.phone"]'], [2, 'label[for=visible-phone]', '#visible-phone']], [phone]);
    await shot(page, 'profile-3', [[3, 'main form[wire\\:submit=save] .button']], ['label[for="profile.about"]']);

    // An invented portrait, drawn here.
    const portrait = Buffer.from(await page.evaluate(() => {
        const c = Object.assign(document.createElement('canvas'), { width: 900, height: 1200 }), p = c.getContext('2d');
        const round = (color, x, y, w, h) => { p.fillStyle = color; p.beginPath(); p.ellipse(x, y, w, h, 0, 0, 7); p.fill(); };
        p.fillStyle = '#cfe3dd'; p.fillRect(0, 0, 900, 1200);
        round('#b5503c', 450, 1130, 400, 420);
        round('#b5503c', 450, 520, 265, 330);
        round('#8a5a3c', 450, 540, 185, 235);
        round('#2b1a12', 385, 510, 17, 20); round('#2b1a12', 515, 510, 17, 20);
        p.strokeStyle = '#2b1a12'; p.lineWidth = 11; p.lineCap = 'round'; p.beginPath(); p.arc(450, 600, 75, 0.4, 2.74); p.stroke();
        return c.toDataURL('image/png').split(',')[1];
    }), 'base64');
    const mine = page.locator('#picture');
    await shot(page, 'picture-1', [[1, mine.locator('label[for=photo]')]], [mine]);
    await page.setInputFiles('#photo', { name: 'me.png', mimeType: 'image/png', buffer: portrait });
    await mine.locator('canvas').waitFor();
    await page.locator('#zoom').fill('1.6');
    await page.selectOption('#picture_for', 'members');
    await shot(page, 'picture-3', [[2, mine.locator('canvas'), '#zoom'], [3, 'label[for=picture_for]', '#picture_for', mine.locator('form .button')]], [mine]);

    await go(page, '/me');
    await shot(page, 'employment-2', [[2, '#employment select', '#employment .button']], ['#employment h2']);
    await shot(page, 'book-4', [[4, page.locator('#in-book label').first(), page.locator('#in-book .button')]], ['#in-book h2']);
    const work = page.locator('#work');
    await work.locator('button[wire\\:click*=skill]').click();
    await work.locator('form input').first().waitFor();
    await work.locator('button[wire\\:click=addName]').click();
    await work.locator('form input').nth(1).waitFor();
    await still(page);
    await work.locator('form input').nth(0).fill('Arabic');
    await work.locator('form input').nth(1).fill('Hausa');
    await page.selectOption('[id="entry.field"]', 'languages');
    await shot(page, 'work-2', [[2, work.locator('form input').first(), work.locator('button[wire\\:click=addName]')], [3, 'label[for="entry.audience"]', '[id="entry.audience"]', has(page, '#work form', '[id="entry.audience"]').locator('button.button').first()]]);
    await go(page, '/skills');
    await page.fill('#search', 'Katsina');
    await still(page);
    await shot(page, 'helper-1', [[1, 'label[for=search]', '#search', '#field'], [2, 'main [role=group]']], ['h1', 'main ul li']);

    await go(page, '/market');
    await shot(page, 'sell-1', [[1, 'main a[href$="/market/new"]']], ['h1']);
    await page.fill('#search', 'Kaftan');
    await shot(page, 'buy-1', [[1, 'label[for=search]', '#search', '#trade']], ['main li a[href*="/market/"]']);
    await page.click('main li a[href*="/market/"]');
    await page.waitForLoadState('networkidle');
    await shot(page, 'buy-2', [[2, 'main a[href^="https://wa.me/"]', 'main a[href^="tel:"]', 'main a[href="#questions"]']], ['h1']);
    await go(page, '/market/new');
    await page.fill('[id="about.name"]', 'Example Spices');
    await page.selectOption('[id="about.trade"]', 'food');
    await page.fill('[id="about.about"]', 'Yaji, daddawa');
    await page.fill('[id="about.whatsapp"]', '0800 000 0000');
    await shot(page, 'sell-2', [[2, '#business > .button']], ['label[for="about.town"]']);
    await Promise.all([page.waitForURL(/edit/), page.click('#business > .button')]);
    await page.fill('[id="ware.name"]', 'Yaji');
    await page.fill('[id="ware.price"]', '2,000');
    await shot(page, 'sell-3', [[3, '#ware']]);

    await go(page, '/records');
    await shot(page, 'paper-1', [[1, 'main a[href$="/list"]']], ['h1']);
    await go(page, '/people/7/list');
    await page.fill('#text', '1. Murtala\n2. Kabiru\n3. Shafa');
    await shot(page, 'paper-2', [[2, 'label[for=text]', '#text', 'label[for=photo]'], [2, 'main form button.button']]);
    await go(page, '/people/9/list');
    await shot(page, 'paper-3', [[3, page.locator('#names [role=group]').nth(2)]], ['#names h2']);
    await shot(page, 'paper-4', [[4, '#names .panel button.button']], ['label[for=note]']);
    await go(page, '/ask');
    await page.fill('#question', { en: 'How is Idris related to Halima?', ha: 'Yaya Idris yake da Halima?', 'ha-Arab': 'Yaya Idris yake da Halima?' }[language]);
    await shot(page, 'ask-1', [[1, '#question', '[data-speak]'], [2, '[data-ask]']], ['h1']);
    await go(page, '/suggestions');
    await shot(page, 'idea-1', [[1, 'main form .bg-tint .button', '#text']], ['main form h2']);
    await shot(page, 'idea-3', [[3, page.locator('main li.card button').first()]], [page.locator('main li.card').first()]);
    await go(page, '/news');
    await shot(page, 'news-1', [[1, 'main a[href$="/news/new"]']], ['h1']);
    await go(page, '/news/new');
    await page.selectOption('#kind', 'gathering');
    await still(page);
    await page.fill('#facts', language === 'en' ? 'Family lunch, Saturday 16 January, 1 pm, at the old house' : 'Abincin iyali, Asabar 16 ga Janairu, karfe 1, a tsohon gida');
    await shot(page, 'news-2', [[1, '#kind', '#house', 'label[for=kind]'], [2, 'label[for=facts]', '#facts', 'button[wire\\:click=compose]']]);
    await page.fill('#day', '2027-01-16');
    await page.fill('#time', '13:00');
    await shot(page, 'news-3', [[3, 'label[for=day]', '#day', '#place', has(page, 'label', '[wire\\:model=replies]')]]);
    await shot(page, 'news-4', [[4, page.locator('main form button.button').last()]], ['#picture-label']);
    await go(page, '/news');
    await page.click('main li a[href*="/news/"]');
    await page.waitForURL(/news\/\d+/);
    await find(page, page.locator('main input[type=search]'), 'Ladi');
    await shot(page, 'photograph-2', [[2, page.locator('main input[type=search]'), 'main ul.absolute']], ['main section img']);

    const told = (en, ha) => (language === 'en' ? en : ha);
    await go(page, '/me');
    const tell = has(page, 'main form', '#words');
    await tell.locator('#words').fill(told('I am a nurse in Katsina since 2015, and I speak Arabic.', 'Ni ma\'aikaciyar jinya ce a Katsina tun 2015, kuma ina jin Larabci.'));
    await shot(page, 'tell-1', [[1, tell.locator('label'), '#words'], [2, tell.locator('button.button')]], [tell.locator('h3')]);
    await go(page, '/skills');
    await page.fill('#need', told('My daughter wants to learn sewing', '\'Yata tana son koyon ɗinki'));
    await shot(page, 'need-1', [[1, 'label[for=need]', '#need', has(page, 'main form', '#need').locator('button.button')]], ['h1']);
    await go(page, '/branches');
    await shot(page, 'branches-1', [[1, page.locator('main ul a[href*="/branches/"]').first()]], ['h1']);
    await go(page, '/branches/2');
    await shot(page, 'branches-3', [[2, page.locator('main ul a[href*="/branches/"]').first()], [3, 'main a[href*="/news/new"]']], ['h1']);
    await go(page, '/voices/new');
    await shot(page, 'voices-2', [[2, 'main button[x-on\\:click=record]', has(page, 'main label', 'input[type=file]')]], ['h1']);
    const tone = Buffer.alloc(16044, 128); // two silent seconds
    tone.write('RIFF', 0); tone.writeUInt32LE(16036, 4); tone.write('WAVEfmt ', 8); tone.writeUInt32LE(16, 16); tone.writeUInt16LE(1, 20); tone.writeUInt16LE(1, 22);
    tone.writeUInt32LE(8000, 24); tone.writeUInt32LE(8000, 28); tone.writeUInt16LE(1, 32); tone.writeUInt16LE(8, 34); tone.write('data', 36); tone.writeUInt32LE(16000, 40);
    await page.setInputFiles('main input[type=file]', { name: 'elder.wav', mimeType: 'audio/wav', buffer: tone });
    await page.locator('main audio').waitFor();
    await page.fill('#consent_on', '2026-12-30');
    await page.locator('main input[wire\\:model=agreed]').check();
    await shot(page, 'voices-4', [[4, 'label[for=consent]', '#audience', has(page, 'main label', '[wire\\:model=agreed]')], [4, page.locator('main form button.button').last()]]);

    await go(page, '/branches/6');
    await shot(page, 'book-2', [[2, '#book form .button']], ['#book']);
    await go(page, '/books');
    const bought = has(page, 'main .card', 'a[href*="/book"]');
    await shot(page, 'book-3', [[3, bought.locator('a').first(), bought.locator('a').last()]], [bought]);
    await go(page, '/me');
    const weekly = has(page, 'main section.card', 'button[wire\\:click=switchWeekly]');
    await shot(page, 'weekly-2', [[2, weekly.locator('button')]], [weekly]);
    await go(page, '/opportunities/new');
    await page.selectOption('[id="about.kind"]', 'scholarship');
    await page.fill('[id="about.title"]', told('Nursing scholarship', 'Tallafin karatun jinya'));
    await page.fill('[id="about.about"]', told('For those who finished secondary school with science.', 'Ga waɗanda suka gama sakandare da kimiyya.'));
    await page.fill('[id="about.link"]', 'https://example.org/apply');
    await shot(page, 'opening-2', [[2, 'label[for="about.kind"]', '[id="about.field"]', 'main form button.button']]);
    await go(page, '/opportunities/guides');
    const guide = page.locator('main button[wire\\:click^=choose]').first();
    await shot(page, 'guidance-1', [[1, 'label[for=search]', '#search'], [2, guide]], ['h1']);
    await guide.click();
    await page.fill('#wish', told('I want to learn sewing. Can you show me how to begin?', 'Ina son koyon ɗinki. Za ka iya nuna min yadda zan fara?'));
    await shot(page, 'guidance-2', [[2, 'label[for=wish]', '#wish', 'form[wire\\:submit=ask] button.button']], ['#ask h2']);
    await go(page, '/two-step');
    await page.fill('#password', 'password');
    await shot(page, 'two-step-1', [[1, '#password', 'form[wire\\:submit=start] button']], ['h1']);
    await page.click('form[wire\\:submit=start] button');
    await page.locator('#code').waitFor();
    await page.fill('#code', '123456');
    await shot(page, 'two-step-2', [[2, 'main ol a.button-plain', 'main ol img'], [3, 'main label[for=code]', '#code', 'form[wire\\:submit=confirm] button']], ['main .panel h2']);

    await go(guest, '/privacy');
    await guest.selectOption('#wish', 'hide');
    await guest.fill('#about', 'Shafa Kabiru');
    await guest.fill('#name', 'Shafa');
    await guest.fill('#email', 'shafa@example.com');
    await shot(guest, 'privacy-2', [[2, '#ask form']], ['#ask h2']);
    await guest.click('#ask form button.button');
    await still(guest);

    page = await open('admin@example.com');
    await go(page, '/market');
    await page.click('main li a[href*="/market/"]');
    await page.waitForURL(/market\/\d+/);
    await go(page, '/news');
    await page.click('main li a[href*="/news/"]');
    await page.waitForURL(/news\/\d+/);
    await page.locator('#reason').fill('...');
    await shot(page, 'news-down-2', [[2, 'form[wire\\:submit=takeDown]']], [has(page, 'section.card', '#reason')]);
    await go(page, '/market');
    await page.click('main li a[href*="/market/"]');
    await page.locator('#reason').fill('...');
    await shot(page, 'take-down-2', [[2, 'form[wire\\:submit=takeDown]']], [has(page, 'section.card', '#reason')]);
    await go(page, '/admin');
    await shot(page, 'start-1', [[1, 'section.border-clay']], ['h1']);
    await go(page, '/admin/access');
    const invite = page.locator('form[wire\\:submit=invite]');
    await find(page, picker(invite).first(), 'Kabir');
    await shot(page, 'custodian-1', [[1, invite.locator('label').first(), invite.locator('ul.absolute')]]);
    await invite.locator('ul.absolute button').first().click();
    await still(page);
    await pick(page, picker(invite), 'Ladi');
    await shot(page, 'custodian-2', [[2, 'label[for=task]', '#task', invite.locator('[wire\\:key=house]')], [3, invite.locator('.button')]], [invite.locator('label').first()]);
    await invite.locator('.button').click();
    const ready = page.locator('main a[href^="https://wa.me/"]');
    await ready.waitFor();
    await page.evaluate(() => document.activeElement?.blur());
    await shot(page, 'custodian-3', [[3, ready]], [ready.locator('xpath=../..')]);
    const view = page.locator('main [role=group] button[wire\\:click*=look]');
    await view.nth(1).click();
    await page.locator('main table').waitFor();
    await shot(page, 'accounts-2', [[1, view.nth(1)], [2, 'label[for=show]', '#show']], ['label[for=search]']);
    await view.nth(0).click();
    await page.locator('main table').waitFor({ state: 'detached' });
    await page.fill('#search', 'asmau@example.com');
    await still(page);
    const lone = page.locator('main li.card').first();
    await shot(page, 'join-2', [[1, 'label[for=search]', '#search'], [2, lone.locator('button[wire\\:click^=startJoining]')]], [lone]);
    await lone.locator('button[wire\\:click^=startJoining]').click();
    await picker(lone).waitFor();
    await pick(page, picker(lone), 'Hamza Amina');
    await shot(page, 'join-3', [[3, lone.locator('form[wire\\:submit=joinName] > :first-child'), lone.locator('form .button')]], [lone]);
    await page.fill('#search', 'hamza@example.com');
    await still(page);
    const card = page.locator('main li.card').first();
    await shot(page, 'switch-off-1', [[1, card.locator('button[wire\\:click^=setAccess]')]], [card]);
    await shot(page, 'task-2', [[1, 'label[for=search]', '#search'], [2, card.locator('label').first(), card.locator('select')]], [card]);
    await card.locator('select').selectOption('custodian');
    await picker(card).waitFor();
    await pick(page, picker(card), 'Ladi');
    await shot(page, 'task-3', [[3, card.locator('.max-w-md')]], [card.locator('.border-t')]);

    await go(page, '/admin/backups');
    await shot(page, 'backup-1', [[1, 'main .panel > .button']], ['main .panel > form']);
    await page.click('main .panel > .button');
    const copy = page.locator('main li.card[wire\\:key*=manual]');
    await copy.waitFor();
    await copy.locator('button[wire\\:click^=choose]').click();
    await page.fill('#download-password', 'invented');
    await shot(page, 'backup-2', [[2, 'main li.card form[method=post]']], [copy]);
    await page.fill('#download-password', '');
    await page.fill('#restore-password', 'invented');
    await shot(page, 'backup-3', [[3, 'label[for=restore-password]', '#restore-password', 'main li.card form[wire\\:submit=restore] > button']], ['main li.card form[wire\\:submit=restore]']);

    await go(page, '/admin/updates');
    await shot(page, 'update-2', [[1, 'main .panel button[wire\\:click=check]'], [2, 'main .panel .button']], ['main .panel']);

    await go(page, '/admin/list');
    await page.setInputFiles('#file', { name: 'family.csv', mimeType: 'text/csv', buffer: Buffer.from('record_id,name,sex,parent_id\n901,Bashir,m,67\n902,Asma\'u,f,67\n') });
    await shot(page, 'list-1', [[1, 'main form label[for=file]', '#file', 'main form .button']], ['main form .button']);
    await page.click('main form .button');
    await page.locator('main section[role=status]').waitFor();
    await shot(page, 'list-3', [[2, 'main section[role=status] h2', 'main section[role=status] p'], [3, 'main section[role=status] .button']], ['main section[role=status]']);

    await go(page, '/suggestions');
    await page.locator('main li.card button[wire\\:click^=startAnswer]').first().click();
    await page.locator('form[wire\\:submit=saveAnswer]').waitFor();
    await shot(page, 'ideas-answer-2', [[2, 'form[wire\\:submit=saveAnswer]']], [page.locator('main li.card').first()]);
    await go(page, '/employment');
    await shot(page, 'who-works-1', [[1, 'main [role=group]'], [2, '#show', '#search']], ['h1']);
    await go(page, '/admin/books');
    const [prices, key] = [page.locator('form.panel').first(), page.locator('form.panel').nth(1)];
    await shot(page, 'paid-books-1', [[1, prices.locator('input').first(), prices.locator('input').last(), prices.locator('.button')]], [prices]);
    await shot(page, 'paid-books-2', [[2, '#key', key.locator('.button')]], [key]);
    await go(page, '/admin/history');
    await shot(page, 'history-1', [[1, '#file', page.locator('main form.card .button')]], ['main form.card']);
    await go(page, '/admin/email');
    await page.fill('#address', 'family@example.com');
    await page.fill('#host', 'mail.example.com');
    await page.fill('#username', 'family@example.com');
    await page.fill('#password', 'invented');
    await shot(page, 'email-3', [[3, 'main form label', '#password', 'main form .button']], ['main form']);
    await page.click('main form .button');
    const test = page.locator('button[wire\\:click=test]');
    await test.waitFor();
    await shot(page, 'email-4', [[4, test]], ['label[for=password]', 'main form']);

    await go(page, '/requests');
    const asked = page.locator('#privacy li.panel').first();
    await shot(page, 'privacy-answer-2', [[2, asked.locator('label').first(), asked.locator('button[wire\\:click^=about]')], [4, asked.locator('form')]], [asked.locator('h3')]);
    await go(page, '/opportunities');
    await page.click('main li a[href*="/opportunities/"]');
    await page.waitForURL(/opportunities\/\d+/);
    await page.locator('#reason').fill('...');
    await shot(page, 'opening-down-2', [[2, 'form[wire\\:submit=takeDown]']], [has(page, 'section.card', '#reason')]);
    await go(page, '/fund');
    const kept = page.locator('form[wire\\:submit=record]');
    await page.fill('#amount', '25,000');
    await page.fill('#name', 'Shafa Kabiru');
    await shot(page, 'fund-2', [[2, '#kind', 'label[for=kind]', '#day', '#amount'], [2, kept.locator('label', { has: page.locator('xpath=.') }).filter({ hasText: /./ }).nth(4), '#name'], [2, kept.locator('button.button')]], ['#book h2']);
    await kept.locator('button.button').click();
    const line = page.locator('#book li details').first();
    await line.waitFor();
    await line.locator('summary').click();
    await shot(page, 'fund-4', [[4, line]], [page.locator('#book > ul li').first()]);

    page = custodian;
    await go(page, '/fathers');
    const woman = page.locator('main li.panel').first();
    await shot(page, 'fathers-1', [[1, woman.locator('dl')], [2, woman.locator('> .button-plain')]], [woman]);
    await woman.locator('> .button-plain').click();
    await page.fill('main form input[name=name]', 'Alhaji Garba');
    await shot(page, 'fathers-4', [[2, 'main form fieldset'], [3, 'main form input[type=search]', 'main form input[name=name]'], [4, 'main form .button']], ['main form']);
    await page.click('main form .button');
    await page.locator('main form').waitFor({ state: 'detached' });
    await go(page, '/people?through=mother');
    await shot(page, 'through-1', [[1, 'label[for=through]', '#through']], ['h1', 'main li >> nth=0']);
    const record = (await page.locator('main li a').first().getAttribute('href')).split('/').pop();
    await go(page, '/tree?show=' + record);
    const marked = page.locator('main .node.mothers:visible').first();
    await shot(page, 'through-2', [[2, marked]], [marked.locator('xpath=preceding::li[contains(@class,"open")][1]')]);

    await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
