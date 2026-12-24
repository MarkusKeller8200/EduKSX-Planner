/**
 * Bildschirmfotos für /hilfe neu aufnehmen, hell und dunkel, nur aus einer Instanz mit erfundenen Daten
 * (`php artisan migrate:fresh`, `planner:demo`, dazu erfundene Konten unter `schule.example`).
 *
 *     PLANNER_URL=http://localhost:8000 PLANNER_EMAIL=… PLANNER_PASSWORD=… PLANNER_TOTP=… node scripts/hilfe-bilder.mjs
 *
 * PLANNER_TOTP ist der Schlüssel des zweiten Faktors eines Testkontos mit der Rolle Administration. Playwright gehört
 * nicht zu den Abhängigkeiten: vorher `npm install --no-save playwright` und `npx playwright install chromium`.
 */
import { createHmac } from 'node:crypto';
import { mkdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const { chromium } = createRequire(import.meta.url)('playwright');
const { PLANNER_URL, PLANNER_EMAIL, PLANNER_PASSWORD, PLANNER_TOTP } =
    process.env;
const BASE = PLANNER_URL ?? 'http://localhost:8000';
const WIDTH = 1000;
// Name, Seite und Höhe; dieselbe Höhe steht in resources/js/pages/info/hilfe.tsx
const SHOTS = [
    ['uebersicht', '/', 640],
    ['zeitleiste', '/kalender', 640],
    ['termin', '/termine/neu', 640],
    ['schuljahre', '/schuljahre', 340],
    ['benutzer', '/admin/benutzer', 460],
];

function code() {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = PLANNER_TOTP.split('')
        .map((c) => alphabet.indexOf(c).toString(2).padStart(5, '0'))
        .join('');
    const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    const at = hash[19] & 15;

    return String((hash.readUInt32BE(at) & 0x7fffffff) % 1e6).padStart(6, '0');
}

/** Der Browser rechnet um: So braucht das Skript keine Bildbibliothek. */
async function webp(page, png) {
    const data = await page.evaluate(async (source) => {
        const image = new Image();
        image.src = `data:image/png;base64,${source}`;
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = image.width;
        canvas.height = image.height;
        canvas.getContext('2d').drawImage(image, 0, 0);

        return canvas.toDataURL('image/webp', 0.85).split(',')[1];
    }, png.toString('base64'));

    return Buffer.from(data, 'base64');
}

mkdirSync('public/bilder/hilfe', { recursive: true });
const browser = await chromium.launch();
const context = await browser.newContext({
    viewport: { width: WIDTH + 256, height: 800 },
    deviceScaleFactor: 1.5,
    locale: 'de-CH',
    timezoneId: 'Europe/Zurich',
});
const page = await context.newPage();
await page.goto(`${BASE}/anmelden`);
await page.locator('[name=username]').fill(PLANNER_EMAIL);
await page.locator('[name=password]').fill(PLANNER_PASSWORD);
await page.keyboard.press('Enter');
await page.waitForURL('**/anmelden/code');
await page.locator('input').first().fill(code());
await page.keyboard.press('Enter');
await page.waitForURL((url) => !url.pathname.startsWith('/anmelden'));

for (const scheme of ['light', 'dark']) {
    await page.emulateMedia({ colorScheme: scheme });
    for (const [name, path, height] of SHOTS) {
        await page.goto(BASE + path);
        await page.waitForLoadState('networkidle');
        // nur der Inhalt, ohne Menü und Kopfzeile: auf dem Handy besser zu lesen
        const box = await page.locator('main').boundingBox();
        const png = await page.screenshot({
            clip: { x: box.x, y: box.y, width: WIDTH, height },
        });
        const suffix = scheme === 'dark' ? '-dunkel' : '';
        writeFileSync(
            `public/bilder/hilfe/${name}${suffix}.webp`,
            await webp(page, png),
        );
    }
}
await browser.close();
