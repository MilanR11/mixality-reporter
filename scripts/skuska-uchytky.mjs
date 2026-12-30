// Úchytka tlačidla v skutočnom prehliadači: presúvanie, schovávanie, vysunutie pri novinke.
// 1. stránka: MXR_DUMP=/cesta/page.html vendor/bin/phpunit --filter=dump_page
// 2. PLAYWRIGHT=/cesta/node_modules/playwright/index.mjs node scripts/skuska-uchytky.mjs page.html [priečinok na obrázky]
import fs from 'node:fs';
import assert from 'node:assert';

const pw = await import(process.env.PLAYWRIGHT || 'playwright');
const [pageFile, out = '/tmp'] = process.argv.slice(2);
const html = fs.readFileSync(pageFile, 'utf8').replace('</h1>', '</h1><input id="pole" placeholder="pole">' + '<p>Riadok textu na stránke zákazníka s dôležitou informáciou.</p>'.repeat(60));

async function open(browser, options) {
    const page = await (await browser.newContext(options)).newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.route('**/*', route => new URL(route.request().url()).pathname === '/'
        ? route.fulfill({ contentType: 'text/html; charset=utf-8', body: html })
        : route.abort());
    await page.goto('http://localhost/');
    await page.waitForTimeout(500);
    return { page, errors };
}
const box = page => page.locator('.mxr-fab').boundingBox();
const isOpen = page => page.evaluate(() => document.querySelector('[data-mxr-dialog]').open);
const near = (a, b, what) => assert.ok(Math.abs(a - b) <= 1.5, `${what}: ${a} != ${b}`);
async function drag(page, x, y) {
    const b = await box(page);
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2);
    await page.mouse.down();
    await page.mouse.move(x, y, { steps: 8 });
    await page.mouse.up();
    await page.waitForTimeout(300);
}

const browser = await pw.chromium.launch();

const { page, errors } = await open(browser, { viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
let b = await box(page);
near(b.width, 22, 'šírka úchytky'); near(b.x + b.width, 390, 'vpravo'); near(b.y, (844 - 56) * .66, 'dve tretiny');
await page.screenshot({ path: `${out}/u1-uchytka.png` });

for (const [edge, x, y] of [['left', 20, 300], ['top', 200, 15], ['bottom', 120, 830], ['right', 370, 200]]) {
    await drag(page, x, y);
    assert.equal(await page.getAttribute('.mxr-fab', 'data-edge'), edge);
    assert.equal(await isOpen(page), false, 'po potiahnutí sa okno neotvorí: ' + edge);
    b = await box(page);
    near({ left: b.x, right: 390 - b.x - b.width, top: b.y, bottom: 844 - b.y - b.height }[edge], 0, 'prichytená: ' + edge);
    await page.screenshot({ path: `${out}/u2-${edge}.png` });
}

await drag(page, 10, 500);
await page.reload(); await page.waitForTimeout(500);
assert.equal(await page.getAttribute('.mxr-fab', 'data-edge'), 'left', 'poloha sa pamätá');
await page.setViewportSize({ width: 844, height: 390 });
near((await box(page)).x, 0, 'po otočení ostane na kraji');
await page.setViewportSize({ width: 390, height: 844 });

const away = () => page.locator('.mxr-fab.mxr-away').count();
await page.focus('#pole'); assert.equal(await away(), 1, 'pri písaní sa schová');
await page.locator('#pole').blur(); assert.equal(await away(), 0);
await page.mouse.wheel(0, 600); await page.waitForTimeout(300); assert.equal(await away(), 1, 'rolovanie dole');
await page.mouse.wheel(0, -200); await page.waitForTimeout(300); assert.equal(await away(), 0, 'rolovanie hore');

await page.mouse.wheel(0, 600); await page.waitForTimeout(300);
await page.evaluate(() => { const n = document.querySelector('[data-mxr-badge]'); n.textContent = '2'; n.hidden = false; });
await page.waitForTimeout(400);
assert.equal(await away(), 0, 's novinkou sa vysunie');
near((await box(page)).width, 50, 'vysunutá');
await page.screenshot({ path: `${out}/u3-novinka.png` });

await page.click('.mxr-fab');
assert.equal(await isOpen(page), true, 'ťuknutie otvorí okno');
assert.deepEqual(errors, []);

const pc = await open(browser, { viewport: { width: 1280, height: 800 } });
b = await box(pc.page);
near(b.width, 48, 'kruh'); near(b.x + b.width, 1262, 'vpravo'); near(b.y + b.height, 782, 'dole');
await drag(pc.page, 600, 10);
assert.equal(await pc.page.getAttribute('.mxr-fab', 'data-edge'), 'top');
near((await box(pc.page)).y, 18, 'hore s odsadením');
await pc.page.click('.mxr-fab');
assert.equal(await isOpen(pc.page), true);
assert.deepEqual(pc.errors, []);

await browser.close();
console.log('Úchytka: v poriadku.');
