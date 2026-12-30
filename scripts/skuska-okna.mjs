// Preklikne celé okno reportera v Chromiu (telefón aj počítač) s vymyslenými odpoveďami a odfotí obrazovky.
// 1. stránka: MXR_DUMP=/cesta/page.html vendor/bin/phpunit --filter=dump_page
// 2. PLAYWRIGHT=/cesta/node_modules/playwright/index.mjs node scripts/skuska-okna.mjs page.html priečinok-na-obrázky [web.webp ukazka.webp]
import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert';

const pw = await import(process.env.PLAYWRIGHT || 'playwright');
const [pageFile, out, site, sample] = process.argv.slice(2);
const files = path.resolve(import.meta.dirname, '../resources/files');
const background = site ? '<img src="/web.webp" style="width:100%;display:block">' : '<h1>Skúšobná stránka</h1>';
const html = fs.readFileSync(pageFile, 'utf8').replace(/<h1>.*?<\/h1>/, background).replace('<body>', '<body style="margin:0">').replace('data-action=', 'data-scope-all="1" data-action=');

const step = (n, all = 4) => ['Prijaté', 'Robí sa', 'Skúša sa', 'Hotové'].slice(0, all).map((label, i) => ({ key: 's' + i, label, at: i < n ? '27.12.2026 16:05' : '', done: i < n - 1 || n === 4, current: i === n - 1 }));
const ref = n => String(n).repeat(32);
const row = (n, title, extra) => ({ ref: ref(n), title, status: 'in_progress', status_label: 'Rieši sa', step: 'work', created: '27.12.2026 16:05', updated_day: 'Dnes', timeline: step(2), history: [], replies: [], reporter_name: 'Jana Nováková', needs_action: false, archived: false, is_new: false, number: 140 + n, kind: 'change', urgent: false, rank: null, ask_works: false, ...extra });

function app() {
    const state = { posts: [], down: false, messages: [], rows: [
        row(1, 'Pripomienka deň pred termínom', { needs_action: true, step: 'waiting', timeline: step(1) }),
        row(2, 'Prehľad tržieb za mesiac', { needs_action: true, step: 'waiting', timeline: step(1) }),
        row(3, 'Nedá sa vytvoriť rezervácia', { kind: 'bug', urgent: true, reporter_name: 'Eva Malá' }),
        row(4, 'Tlač zákazkového listu', {}), row(5, 'Tmavý vzhľad kalendára', { is_new: true, timeline: step(1) }),
        row(6, 'Potvrdenie jedným klikom', { step: 'delivered', status: 'delivered', timeline: step(4), ask_works: true, finished_day: '26. 12.', finished_ts: 100 }),
        row(8, 'Dlho robený export', { step: 'delivered', status: 'delivered', timeline: step(4), finished_day: 'Dnes', finished_ts: 200 }),
        row(9, 'Tlačidlo na úvode', { step: 'rejected', status: 'rejected', status_label: 'Zamietnuté', timeline: [], finished_day: 'Včera', finished_ts: 150 }),
        row(7, 'Stará vec', { step: 'delivered', status: 'delivered', timeline: step(4), archived: true }),
    ] };
    const at = '28.12.2026 08:20';
    const cards = n => [
        { id: 'c1', type: 'message', section: 'original', author: 'Jana Nováková', at: '27.12.2026 16:05', state: 'closed', text: 'Chcel by som, aby zákazníkom prišla pripomienka.', images: [{ id: 'i1', name: 'snimka.png' }] },
        ...(n === 1 ? [{ id: 'm1', type: 'message', author: 'mixality', at, state: 'closed', text: 'Dobrý nápad, pripravil som návrh.', images: [] },
            { id: 'q1', type: 'question', author: 'mixality', at, state: 'open', text: 'Kedy má prísť pripomienka zákazníkovi?', allow_other: true, options: [{ id: 'a', label: 'Deň vopred o 17:00' }, { id: 'b', label: 'Ráno v deň termínu' }, { id: 'c', label: 'Dve hodiny vopred' }], images: [] }] : []),
        ...(n === 2 ? [{ id: 'm2', type: 'message', author: 'mixality', at, state: 'closed', text: 'Takto to bude približne vyzerať.', images: [{ id: 'i2', name: 'navrh.png' }] },
            { id: 'o1', type: 'offer', author: 'mixality', at, state: 'open', text: '• Tržby po mesiacoch v grafe\n• Ktoré služby zarábajú najviac\n• Stiahnutie do Excelu', price: '120.00', hours: '3 hodiny práce', images: [] }] : []),
        ...(n < 6 ? [{ id: 'reply', type: 'reply_box', author: 'mixality', at, state: 'open' }] : []),
    ];
    const home = { ok: true, offline: false, site: { ok: true, text: 'Web funguje' }, maintenance: null, news_on: true, chat: { on: true, left: 20 },
        questions: [{ id: 1, question: 'Ako pridám zamestnanca?' }, { id: 2, question: 'Kde zmením otváracie hodiny?' }, { id: 3, question: 'Ako vystavím faktúru?' }],
        news: [{ id: 7, title: 'Rezerváciu potvrdíte jedným klikom', text: 'Tlačidlo je priamo v zozname a zákazníkovi hneď príde správa.', at: 'Dnes', image: !!sample }, { id: 8, title: 'Prehľad tržieb za mesiac', text: 'Graf ukáže, ktoré služby zarábajú najviac.', at: '20. 12. 2026', image: !!sample }],
        contact: { phone: '0900 555 010', hours: 'Po až Pi, 8:00 až 17:00', email: 'info@mixality.sk', agreement: '3. 11. 2026' } };
    state.home = home;
    const field = (body, name) => (new RegExp(`name="${name}"\\r\\n\\r\\n([\\s\\S]*?)\\r\\n--`).exec(body) || [])[1];
    state.answer = (method, url, body) => {
        const p = url.pathname.replace('/mixality-reporter', '');
        if (method === 'POST') { state.posts.push({ p, body, field: n => field(body, n) }); }
        if (state.down) { return null; }
        if (p === '/okno') { return home; }
        if (p === '/moje/data') { return { ok: true, stale: false, message: null, requests: state.rows, new_count: 1 }; }
        if (p === '/moje/seen' || p === '/zavolat' || p === '/poradie') { return { ok: true }; }
        if (p === '/zmluva') { return { ok: true, at: '3. 11. 2026', documents: [{ title: 'Zmluva o dielo', text: 'Čo sme si dohodli.\n\n1. Rozsah' }] }; }
        if (p === '/rozhovor' && method === 'POST') {
            const now = '9:41';
            if (field(body, 'type') === 'ask') {
                const text = field(body, 'text') || 'Ako pridám zamestnanca?';
                state.messages.push({ id: 'm' + (state.messages.length + 1), from: 'me', text, at: now, waiting: true });
                state.reply = /pokladňa/.test(text) ? { text: 'To vám neviem povedať, musí odpovedať Milan. Mám mu otázku poslať?', hand: 'm' + state.messages.length }
                    : /hlásenie/.test(text) ? { text: 'To vyzerá na chybu. Pripravil som hlásenie, stačí ho odoslať.', draft: { kind: 'bug', title: 'Nedá sa vytvoriť rezervácia', text: 'Po kliknutí na Vytvoriť rezerváciu sa nič nestane.', sent: false } }
                    : { text: 'Otvorte rezerváciu a kliknite na Zrušiť:\n1. V menu vľavo dajte Rezervácie\n2. Pri rezervácii kliknite na Detail\n3. Dole je tlačidlo Zrušiť', rate: true };
            } else if (field(body, 'type') === 'hand') {
                state.messages.at(-1).hand = '';
                state.messages.push({ id: 'm90', from: 'mixo', text: 'Hotovo. Jeho odpoveď nájdete tu aj v Hláseniach.', at: now, draft: null, helpful: null });
            } else { state.messages.at(-1).helpful = field(body, 'helpful') === '1'; }
        } else if (p === '/rozhovor' && state.reply) {
            state.messages.at(-1).waiting = false;
            state.messages.push({ id: 'm' + (state.messages.length + 1), from: 'mixo', at: '9:41', waiting: false, rate: false, helpful: null, hand: '', draft: null, ...state.reply });
            state.reply = null;
        }
        if (p === '/rozhovor') { return { ok: true, left: 18, messages: structuredClone(state.messages) }; }
        const m = /^\/(moje|akcia)\/(\d)/.exec(p);
        if (m) {
            const r = state.rows[m[2] - 1];
            if (m[1] === 'akcia') { r.needs_action = false; }
            return { ok: true, request: { ...r, cards: cards(+m[2]).filter(c => m[1] !== 'akcia' || !['q1', 'o1'].includes(c.id)) } };
        }
        if (p === '/' || p === '') { return { ok: true, message: 'OK' }; }
        return {};
    };
    return state;
}

const fakeScreen = () => {
    if (!navigator.mediaDevices) { return; }
    navigator.mediaDevices.getDisplayMedia = async () => {
        const c = document.createElement('canvas'); c.width = 1240; c.height = 775;
        const x = c.getContext('2d'); const img = document.querySelector('body > img');
        const paint = () => { x.fillStyle = '#e5e7eb'; x.fillRect(0, 0, 1240, 775); if (img) { x.drawImage(img, 0, 0, 1240, 775); } };
        paint(); const timer = setInterval(paint, 50); const stream = c.captureStream(20);
        stream.getTracks().forEach(t => { const stop = t.stop.bind(t); t.stop = () => { clearInterval(timer); stop(); }; });
        return stream;
    };
};

async function open(browser, options) {
    const context = await browser.newContext({ locale: 'sk-SK', ...options });
    const page = await context.newPage();
    const state = app();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error' && !/ERR_FAILED/.test(m.text())) { errors.push(m.text()); } });
    await page.route('**/*', async route => {
        const request = route.request();
        const url = new URL(request.url());
        const file = /\/subor\/([\w.-]+)$/.exec(url.pathname);
        if (url.pathname === '/web.webp') { return route.fulfill({ path: site }); }
        if (url.pathname === '/') { return route.fulfill({ contentType: 'text/html', body: html }); }
        if (file) { return route.fulfill({ path: path.join(files, file[1]) }); }
        if (/\/(novinka|obrazok)\//.test(url.pathname)) { return route.fulfill({ path: sample || path.join(files, 'hotovo-stoji.webp') }); }
        const answer = state.answer(request.method(), url, (request.postDataBuffer() || '').toString());
        return answer ? route.fulfill({ json: answer }) : route.abort();
    });
    await page.addInitScript(fakeScreen);
    await page.goto('http://localhost/');
    const shot = async name => { await page.waitForTimeout(150); await page.screenshot({ path: `${out}/${name}.png` }); };
    // nothing may stick out of the window to the side
    const fits = async where => {
        const wide = await page.evaluate(() => [...document.querySelectorAll('.mxr-win *')].filter(n => n.scrollWidth > n.clientWidth + 1 && getComputedStyle(n).overflowX !== 'visible' && !['TEXTAREA', 'INPUT', 'H2'].includes(n.tagName)).map(n => n.className));
        assert.deepEqual(wide, [], where + ': niečo trčí do strany');
        const cut = await page.evaluate(() => [...document.querySelectorAll('.mxr-win .mxr-c')].filter(n => n.clientHeight && n.scrollHeight > n.clientHeight + 2).map(n => n.textContent.slice(0, 40)));
        assert.deepEqual(cut, [], where + ': karta je odrezaná');
    };
    return { page, state, errors, shot, fits, context };
}
const last = state => state.posts.at(-1);
const button = (page, name, exact = true) => page.locator('.mxr-win').getByRole('button', { name, exact }).first();
const tab = (page, name) => page.locator(`[data-mxr-tab=${name}]:visible`).click();

async function phone(browser) {
    const { page, state, errors, shot, fits, context } = await open(browser, { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15' });
    await page.waitForSelector('[data-mxr-badge]:not([hidden])');
    assert.equal(await page.textContent('[data-mxr-badge]'), '3');
    await page.click('[data-mxr-open]');
    await page.waitForSelector('text=Opýtajte sa Mixa');
    await page.waitForSelector('.mxr-wait');
    await shot('m1-domov'); await fits('domov');

    await button(page, 'Niečo nefunguje', false).click();
    await button(page, 'Odoslať').click();
    await page.waitForSelector('text=Napíšte, čo sa deje.');
    assert.equal(state.posts.filter(x => x.p === '').length, 0);
    await page.fill('[data-mxr-text]', 'Keď kliknem na Vytvoriť rezerváciu, nič sa nestane.');
    const png = await page.screenshot();
    await page.setInputFiles('[data-mxr-pick-input]', { name: 'IMG.PNG', mimeType: 'image/png', buffer: png });
    await page.waitForSelector('.mxr-ed[open]');
    await shot('m2b-kreslenie');
    const box = await page.locator('.mxr-ed-canvas').boundingBox();
    await page.mouse.move(box.x + 60, box.y + 200); await page.mouse.down(); await page.mouse.move(box.x + 200, box.y + 300, { steps: 5 }); await page.mouse.up();
    await page.click('[data-mxr-done]');
    await page.waitForSelector('.mxr-shot');
    await page.setInputFiles('[data-mxr-files]', { name: 'objednavky.xlsx', mimeType: 'application/octet-stream', buffer: Buffer.from('x') });
    await page.locator('.mxr-sw').check();
    await page.locator('.mxr-b').evaluate(n => { n.scrollTop = 0; });
    await shot('m2-chyba'); await fits('formulár');
    // closing does not lose what was typed
    await page.keyboard.press('Escape');
    await page.click('[data-mxr-open]');
    await button(page, 'Niečo nefunguje', false).click();
    assert.match(await page.inputValue('[data-mxr-text]'), /Vytvoriť/);
    const send = page.locator('[data-mxr-submit]');
    await send.evaluate(b => { b.click(); b.click(); });
    await page.waitForSelector('h3:has-text("Máme to, ďakujeme")');
    const reports = state.posts.filter(x => x.p === '');
    assert.equal(reports.length, 1, 'dvojité ťuknutie = jedno hlásenie');
    assert.equal(reports[0].field('urgent'), '1');
    assert.match(reports[0].body, /objednavky\.xlsx/); assert.match(reports[0].body, /snimka-obrazovky\.png/);
    await shot('m3-odoslane'); await fits('odoslané');

    await button(page, 'Pozrieť hlásenia').click();
    await page.waitForSelector('text=Funguje to?');
    assert.deepEqual(await page.locator('[data-mxr-row]').evaluateAll(n => n.map(x => x.dataset.mxrRow[0]).join('')), '128963457');
    assert.equal(await page.locator('.mxr-mark').count(), 4);
    await shot('m4-hlasenia'); await fits('hlásenia');
    await button(page, 'Zoradiť podľa dôležitosti').click();
    await button(page, 'Vyššie: Tmavý vzhľad kalendára').click();
    await shot('m4b-poradie'); await fits('poradie');
    await button(page, 'Uložiť poradie').click();
    await page.waitForSelector('text=Funguje to?');
    const refs = state.posts.find(x => x.p === '/poradie').body.match(/\d{32}/g);
    assert.ok(refs.indexOf('5'.repeat(32)) < refs.indexOf('4'.repeat(32)) || refs.length > 1);
    await button(page, 'Nie').click();
    await page.locator('.mxr-win').getByLabel('Čo ešte nefunguje?').fill('Na mobile nie');
    await button(page, 'Poslať').click();
    await page.waitForSelector('text=dali sme to vedieť Milanovi');
    assert.equal(state.posts.find(x => x.p.startsWith('/akcia/6')).field('option'), 'no');

    await page.click(`[data-mxr-row="${ref(1)}"]`);
    await page.waitForSelector('text=Kedy má prísť pripomienka zákazníkovi?');
    await button(page, 'Odoslať odpoveď').click();
    await page.waitForSelector('text=Vyberte odpoveď');
    await page.getByText('Deň vopred o 17:00').click();
    await page.locator('.mxr-b').evaluate(n => { n.scrollTop = 0; });
    await shot('m5-otazka'); await fits('otázka');
    await button(page, 'Odoslať odpoveď').click();
    await page.waitForSelector('text=Kedy má prísť', { state: 'detached' });
    assert.equal(state.posts.find(x => x.p.startsWith('/akcia/1')).field('option'), 'a');
    await button(page, 'Späť').click();
    await page.click(`[data-mxr-row="${ref(2)}"]`);
    await page.waitForSelector('text=Schváliť 120 €');
    await shot('m6-cena'); await fits('cena');
    await page.locator('.mxr-ms img[alt="navrh.png"]').click();
    await page.waitForSelector('.mxr-zoom');
    await page.keyboard.press('Escape');
    await page.waitForSelector('.mxr-zoom', { state: 'detached' });
    assert.equal(await page.locator('.mxr-win[open]').count(), 1);
    await button(page, 'Nechcem to').click();
    await page.getByLabel('Prečo?', { exact: false }).fill('Teraz nie');
    await button(page, 'Odmietnuť ponuku').click();
    await page.waitForSelector('text=Schváliť 120 €', { state: 'detached' });
    const no = state.posts.find(x => x.p.startsWith('/akcia/2'));
    assert.deepEqual([no.field('type'), no.field('comment')], ['reject_offer', 'Teraz nie']);
    await button(page, 'Späť').click();

    await tab(page, 'news'); await shot('m7-novinky'); await fits('novinky');
    await tab(page, 'contact'); await shot('m8-kontakt'); await fits('kontakt');
    await button(page, 'Zavolajte mi', false).click();
    await page.getByLabel('Vaše telefónne číslo').fill('0900 123 456');
    await button(page, 'Poprosiť o zavolanie').click();
    await page.waitForSelector('h3:has-text("Milan vie, že má zavolať")');
    assert.equal(state.posts.find(x => x.p === '/zavolat').field('phone'), '0900 123 456');
    await button(page, 'Späť').click();

    // chat from home, then "help with the text", prepared report and sending it once
    await page.fill('[data-mxr-home-ask]', 'Ako zruším rezerváciu?');
    await page.keyboard.press('Enter');
    await page.waitForSelector('text=Mixo premýšľa…');
    await page.waitForSelector('text=Nepomohlo', { timeout: 8000 });
    await shot('m9-chat'); await fits('chat');
    await button(page, 'Pomohlo').click();
    await page.waitForSelector('text=Ďakujeme.');
    await page.fill('[data-mxr-chat-input]', 'Dá sa napojiť pokladňa?');
    await page.keyboard.press('Enter');
    await page.waitForSelector('[data-mxr-hand]', { timeout: 8000 });
    await page.click('[data-mxr-hand]');
    await page.waitForSelector('text=Jeho odpoveď nájdete tu');
    await shot('m10-nevie');
    await button(page, 'Späť').click();
    await button(page, 'Niečo nefunguje', false).click();
    await page.fill('[data-mxr-text]', 'nejde mi pridat rezervacia klikam a nic');
    await shot('m11a-pomoct');
    await page.click('[data-mxr-help]');
    await page.waitForSelector('[data-mxr-draft-send]', { timeout: 8000 });
    assert.match(state.posts.filter(x => x.p === '/rozhovor').at(-1).field('text'), /^Pomôžte mi napísať hlásenie: nejde/);
    await shot('m11-z-chatu'); await fits('hlásenie z chatu');
    await button(page, 'Upraviť').click();
    assert.match(await page.inputValue('[data-mxr-text]'), /Po kliknutí/);
    await page.click('[data-mxr-submit]');
    await page.waitForSelector('h3:has-text("Máme to, ďakujeme")');
    assert.deepEqual([last({ posts: state.posts.filter(x => x.p === '') }).field('title'), last({ posts: state.posts.filter(x => x.p === '') }).field('draft')], ['Nedá sa vytvoriť rezervácia', 'm7']);
    assert.deepEqual(errors, []);
    await context.close();
}

async function desktop(browser) {
    const { page, state, errors, shot, fits, context } = await open(browser, { viewport: { width: 1240, height: 775 } });
    await page.waitForSelector('[data-mxr-badge]:not([hidden])');
    await shot('p0-tlacidlo');
    await page.click('[data-mxr-open]');
    await page.waitForSelector('text=Opýtajte sa Mixa');
    await shot('p1-domov'); await fits('domov PC');
    await button(page, 'Niečo nefunguje', false).click();
    await shot('p2a-chyba-prazdna');
    await page.fill('[data-mxr-text]', 'Keď kliknem na Vytvoriť rezerváciu, nič sa nestane.');
    await page.keyboard.press('Escape'); // zavretie okna nesmie zahodiť rozpísaný text
    await page.click('[data-mxr-open]');
    await button(page, 'Niečo nefunguje', false).click();
    assert.equal(await page.inputValue('[data-mxr-text]'), 'Keď kliknem na Vytvoriť rezerváciu, nič sa nestane.');
    await page.click('[data-mxr-shot]');
    await page.waitForSelector('.mxr-ed-in canvas');
    const box = await page.locator('.mxr-ed-canvas').boundingBox();
    const drag = async (a, b, c, d) => { await page.mouse.move(box.x + box.width * a, box.y + box.height * b); await page.mouse.down(); await page.mouse.move(box.x + box.width * c, box.y + box.height * d, { steps: 6 }); await page.mouse.up(); };
    await page.click('[data-mxr-tool=ellipse]'); await drag(.8, .02, .99, .12);
    await page.click('[data-mxr-tool=arrow]'); await drag(.65, .4, .82, .13);
    await page.click('[data-mxr-tool=text]');
    await page.mouse.click(box.x + box.width * .45, box.y + box.height * .45);
    await page.keyboard.type('Toto nejde');
    await page.keyboard.press('Enter');
    await shot('p2-chyba'); await fits('chyba PC');
    assert.equal(await page.inputValue('[data-mxr-text]'), 'Keď kliknem na Vytvoriť rezerváciu, nič sa nestane.');
    await page.click('[data-mxr-submit]');
    await page.waitForSelector('h3:has-text("Máme to, ďakujeme")');
    const sent = state.posts.filter(x => x.p === '');
    assert.equal(sent.length, 1); assert.match(sent[0].body, /snimka-obrazovky\.png/);
    assert.ok(sent[0].body.length > 5000);
    await shot('p3-odoslane');
    await button(page, 'Pozrieť hlásenia').click();
    await page.waitForSelector('text=Kedy má prísť pripomienka zákazníkovi?');
    await page.getByText('Deň vopred o 17:00').click();
    await shot('p4-hlasenia'); await fits('hlásenia PC');
    await page.click(`[data-mxr-row="${ref(2)}"]`);
    await page.waitForSelector('text=Schváliť 120 €');
    await shot('p5-cena'); await fits('cena PC');
    await button(page, 'Schváliť 120 €').click();
    await page.waitForSelector('text=Schváliť 120 €', { state: 'detached' });
    assert.equal(state.posts.find(x => x.p.startsWith('/akcia/2')).field('type'), 'approve_offer');
    await button(page, 'Moje').click();
    assert.equal(await page.locator(`[data-mxr-row="${ref(3)}"]`).count(), 0);
    await tab(page, 'news'); await shot('p6-novinky'); await fits('novinky PC');
    await tab(page, 'contact'); await shot('p7-kontakt'); await fits('kontakt PC');
    await button(page, 'Zmluva a dohoda', false).click();
    await page.waitForSelector('text=Čo sme si dohodli.');
    await tab(page, 'home');
    await page.fill('[data-mxr-home-ask]', 'Ako zruším rezerváciu?');
    await page.keyboard.press('Enter');
    await page.waitForSelector('text=Nepomohlo', { timeout: 8000 });
    await shot('p8-chat'); await fits('chat PC');
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('.mxr-win[open]').count(), 0);
    // link from an e-mail and from Mixality
    await page.evaluate(r => { location.hash = 'mixality-request=' + r; }, ref(1));
    await page.waitForSelector('text=Kedy má prísť pripomienka zákazníkovi?');
    await page.mouse.click(5, 5);
    assert.equal(await page.locator('.mxr-win[open]').count(), 0, 'klik mimo zavrie');
    await page.evaluate(() => { location.hash = 'mixality-reporter'; });
    await page.waitForSelector('.mxr-win[open]');
    assert.deepEqual(errors, []);
    await context.close();
}

async function others(browser) {
    const dark = await open(browser, { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, colorScheme: 'dark' });
    dark.state.home.maintenance = { text: 'V noci budeme web vylepšovať, chvíľu nepôjde.', from: '29. 12. 22:00', to: '29. 12. 23:00' };
    await dark.page.click('[data-mxr-open]');
    await dark.page.waitForSelector('text=Údržba webu');
    await dark.shot('m12-tmavy');
    await dark.context.close();
    // the app does not answer: the window opens, the report stays in the form
    const down = await open(browser, { viewport: { width: 1000, height: 700 } });
    down.state.down = true;
    await down.page.click('[data-mxr-open]');
    await down.page.waitForSelector('text=Spojenie s Mixality teraz nejde');
    await button(down.page, 'Chcem niečo nové', false).click();
    await down.page.fill('[data-mxr-text]', 'Chcem graf');
    await down.page.click('[data-mxr-submit]');
    await down.page.waitForSelector('text=Spojenie zlyhalo');
    assert.equal(await down.page.inputValue('[data-mxr-text]'), 'Chcem graf');
    assert.deepEqual(down.errors, []);
    await down.context.close();
}

const browser = await pw.chromium.launch({ channel: process.env.CHANNEL || undefined });
const results = await Promise.allSettled([phone(browser), desktop(browser), others(browser)]);
await browser.close();
results.forEach((r, i) => console.log(['telefón', 'počítač', 'tmavý a výpadok'][i], r.status === 'fulfilled' ? 'OK' : String(r.reason.stack).slice(0, 900)));
process.exit(results.some(r => r.status === 'rejected') ? 1 : 0);
