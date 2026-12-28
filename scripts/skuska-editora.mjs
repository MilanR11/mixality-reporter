// Vyskúša editor snímky v skutočnom prehliadači (Chromium aj Firefox), menšie okno aj dotykový telefón (kreslenie priamo vo formulári na počítači skúša skuska-okna.mjs).
// 1. stránka: MXR_DUMP=/cesta/page.html vendor/bin/phpunit --filter=dump_page
// 2. PLAYWRIGHT=/cesta/node_modules/playwright/index.mjs node scripts/skuska-editora.mjs page.html [priečinok na obrázky]
import fs from 'node:fs';
import assert from 'node:assert';

const pw = await import(process.env.PLAYWRIGHT || 'playwright');
const [pageFile, out = '/tmp'] = process.argv.slice(2);
const html = fs.readFileSync(pageFile, 'utf8');

// Instead of the real screen sharing: a drawn "web page".
const fakeScreen = () => {
    if (!navigator.mediaDevices) { return; }
    navigator.mediaDevices.getDisplayMedia = async () => {
        const c = document.createElement('canvas');
        c.width = 1600; c.height = 900;
        const x = c.getContext('2d');
        const paint = () => {
            x.fillStyle = '#e5e7eb'; x.fillRect(0, 0, 1600, 900);
            x.fillStyle = '#374151'; x.fillRect(0, 0, 1600, 90);
            x.font = '40px sans-serif'; x.fillText('Faktúra 2026/001 – spolu 123 €', 100, 300);
        };
        paint();
        const timer = setInterval(paint, 50);
        const stream = c.captureStream(20);
        stream.getTracks().forEach(t => { const stop = t.stop.bind(t); t.stop = () => { clearInterval(timer); stop(); }; });
        return stream;
    };
};

async function prepare(browser, options) {
    const context = await browser.newContext(options);
    const page = await context.newPage();
    const errors = [];
    const sent = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error') { errors.push(m.text()); } });
    await page.route('**/*', async route => {
        const request = route.request();
        if (request.method() === 'POST' && new URL(request.url()).pathname === '/mixality-reporter') {
            sent.push(request.postDataBuffer());
            return route.fulfill({ json: { ok: true, message: 'OK' } });
        }
        if (request.url() === 'http://localhost/') { return route.fulfill({ contentType: 'text/html', body: html }); }
        return route.fulfill({ json: {} });
    });
    await page.addInitScript(fakeScreen);
    await page.goto('http://localhost/');
    await page.click('[data-mxr-open]');
    await page.locator('.mxr-win').getByRole('button', { name: 'Niečo nefunguje' }).click();
    return { context, page, errors, sent };
}

async function drag(page, x1, y1, x2, y2) {
    const box = await page.locator('.mxr-ed-canvas').boundingBox();
    await page.mouse.move(box.x + box.width * x1, box.y + box.height * y1);
    await page.mouse.down();
    await page.mouse.move(box.x + box.width * x2, box.y + box.height * y2, { steps: 8 });
    await page.mouse.up();
}

async function clickAt(page, x, y) {
    const box = await page.locator('.mxr-ed-canvas').boundingBox();
    await page.mouse.click(box.x + box.width * x, box.y + box.height * y);
}

// how many pixels of the editor canvas are red
const red = page => page.evaluate(() => {
    const c = document.querySelector('.mxr-ed-canvas');
    const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data;
    let n = 0;
    for (let i = 0; i < d.length; i += 4) { if (d[i] > 190 && d[i + 1] < 70 && d[i + 2] < 70) { n++; } }
    return n;
});

async function desktop(name, browser) {
    const { context, page, errors, sent } = await prepare(browser, { viewport: { width: 860, height: 800 } });
    await page.click('[data-mxr-shot]');
    await page.waitForSelector('.mxr-ed[open]');
    assert.equal(await red(page), 0);

    await drag(page, .1, .5, .3, .6);                       // pen
    const pen = await red(page);
    assert.ok(pen > 0, 'pen draws');
    for (const [tool, a] of [['arrow', [.7, .7, .4, .4]], ['ellipse', [.05, .25, .5, .42]], ['rect', [.55, .2, .9, .45]]]) {
        const before = await red(page);
        await page.click(`[data-mxr-tool=${tool}]`);
        await drag(page, ...a);
        assert.ok(await red(page) > before, tool + ' draws');
    }
    let before = await red(page);
    await page.click('[data-mxr-tool=text]');
    await clickAt(page, .1, .75);
    await page.keyboard.type('Tu je zlá suma ľščťž');
    await page.screenshot({ path: `${out}/${name}-pisanie.png` });
    await page.keyboard.press('Enter');
    assert.equal(await page.locator('.mxr-ed-text').count(), 0);
    const withText = await red(page);
    assert.ok(withText > before, 'text is written');

    await page.click('[data-mxr-undo]');
    assert.equal(await red(page), before, 'undo removes the text');
    await clickAt(page, .1, .75);
    await page.keyboard.type('Zlá suma');
    await page.click('[data-mxr-color=blue]');               // recolours the text being written
    await page.click('[data-mxr-color=red]');
    assert.equal(await page.locator('.mxr-ed-text').count(), 1);
    await page.keyboard.press('Escape');                     // only the text box closes
    assert.equal(await page.locator('.mxr-ed-text').count(), 0);
    assert.equal(await page.locator('.mxr-ed[open]').count(), 1);
    await clickAt(page, .1, .75);
    await page.keyboard.type('Zlá suma');                    // not confirmed: "Done" keeps it
    await page.screenshot({ path: `${out}/${name}-editor.png` });
    await page.click('[data-mxr-done]');
    await page.waitForFunction(() => !document.querySelector('.mxr-ed'));
    assert.equal(await page.locator('.mxr-win[open]').count(), 1, 'report dialog stays open');

    // reopen: the marks are there; "Cancel" without a change asks nothing, with a change asks
    await page.click('[data-mxr-edit]');
    const reopened = await red(page);
    assert.ok(reopened > before, 'marks stay after reopening');
    let asked = 0;
    page.on('dialog', d => { asked++; d.accept(); });
    await page.click('[data-mxr-cancel]');
    assert.equal(asked, 0);
    await page.click('[data-mxr-edit]');
    await page.click('[data-mxr-undo]');
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => !document.querySelector('.mxr-ed'));
    assert.equal(asked, 1);
    await page.click('[data-mxr-edit]');
    assert.equal(await red(page), reopened, 'cancel brings the marks back');
    await page.click('[data-mxr-cancel]');

    await page.fill('[data-mxr-text]', 'Popis');
    await page.click('[data-mxr-submit]');
    await page.waitForSelector('h3:has-text("Máme to, ďakujeme")');
    assert.equal(sent.length, 1);
    const body = sent[0];
    if (body) { // Firefox does not hand over a body with a file
        const start = body.indexOf(Buffer.from('\x89PNG', 'latin1'));
        const end = body.indexOf(Buffer.from('IEND'), start);
        assert.ok(start > 0 && end > start, 'PNG is sent');
        fs.writeFileSync(`${out}/${name}-odoslane.png`, body.subarray(start, end + 8));
    }
    assert.deepEqual(errors, []);
    await context.close();
}

// iPhone: a picture from the gallery, drawing with a finger (real touch events, Chromium only).
async function phone(browser) {
    const { context, page, errors } = await prepare(browser, {
        viewport: { width: 390, height: 744 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true,
        userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
    });
    const picture = await page.evaluate(() => {
        const c = document.createElement('canvas');
        c.width = 1170; c.height = 2532;
        const x = c.getContext('2d');
        x.fillStyle = '#e5e7eb'; x.fillRect(0, 0, 1170, 2532);
        x.fillStyle = '#374151'; x.font = '60px sans-serif'; x.fillText('Objednávka č. 42', 100, 400);
        return c.toDataURL('image/png').split(',')[1];
    });
    await page.setInputFiles('[data-mxr-pick-input]', { name: 'a.png', mimeType: 'image/png', buffer: Buffer.from(picture, 'base64') });
    await page.waitForSelector('.mxr-ed[open]');

    const cdp = await context.newCDPSession(page);
    const box = await page.locator('.mxr-ed-canvas').boundingBox();
    const at = (x, y) => ({ x: box.x + box.width * x, y: box.y + box.height * y });
    const touch = (type, p) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: p ? [p] : [] });
    await page.tap('[data-mxr-tool=ellipse]');
    await touch('touchStart', at(.05, .12));
    for (let i = 1; i <= 6; i++) { await page.waitForTimeout(60); await touch('touchMove', at(.05 + i * .12, .12 + i * .012)); }
    await page.waitForTimeout(300); // a resting finger: without it Chromium takes the drag for a fling and eats the next tap
    await touch('touchEnd');
    const circled = await red(page);
    assert.ok(circled > 0, 'finger draws');
    await page.tap('[data-mxr-tool=text]');
    await page.touchscreen.tap(at(.6, .5).x, at(.6, .5).y);
    await page.waitForSelector('.mxr-ed-text');
    assert.ok(await page.evaluate(() => document.activeElement.classList.contains('mxr-ed-text')), 'keyboard opens');
    await page.keyboard.type('Dlhý text pri pravom okraji');
    const fits = await page.evaluate(() => {
        const a = document.querySelector('.mxr-ed-text').getBoundingClientRect();
        const c = document.querySelector('.mxr-ed-canvas').getBoundingClientRect();
        const t = document.querySelector('.mxr-ed-text');
        return a.left >= c.left && a.right <= c.right + 1 && t.scrollWidth <= t.clientWidth && t.scrollHeight <= t.clientHeight + 1;
    });
    assert.ok(fits, 'the whole text is visible while writing');
    await page.screenshot({ path: `${out}/telefon-pisanie.png` });
    await page.tap('[data-mxr-done]');
    await page.waitForFunction(() => !document.querySelector('.mxr-ed'));
    await page.tap('[data-mxr-edit]');
    assert.ok(await red(page) > circled, 'text stays');
    await page.screenshot({ path: `${out}/telefon-editor.png` });
    assert.deepEqual(errors, []);
    await context.close();
}

for (const name of (process.env.BROWSERS || 'chromium,firefox').split(',')) {
    const browser = await pw[name].launch();
    await desktop(name, browser);
    if (name === 'chromium') { await phone(browser); }
    await browser.close();
    console.log(name + ': OK');
}
