// Handbook screenshots for the starter chapters in database/seeders/handbook/.
//
// Signs in to a local copy of Anysio as a staff test account and saves each shot in
// shots.json to database/seeders/handbook/images/{book}/{slug}/{file}.
// Look at every picture before committing it: it shows whatever data the account can see.
//
// Setup (once):  cd tools/handbook-shots && npm install
// Run:           node take.mjs            all shots
//                node take.mjs file.png   one shot
//
// Reads from the project's .env:
//   HANDBOOK_SHOTS_URL       site address, e.g. http://localhost/dashboard/Anysio/public (local hosts only)
//   HANDBOOK_SHOTS_EMAIL     a staff test account
//   HANDBOOK_SHOTS_PASSWORD
//   HANDBOOK_SHOTS_BROWSER   optional path to Chrome or Edge
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const projectDir = path.resolve(here, '../..');
const outDir = path.join(projectDir, 'database/seeders/handbook/images');
const only = process.argv[2];

const env = Object.fromEntries(fs.readFileSync(path.join(projectDir, '.env'), 'utf8').split(/\r?\n/)
    .map((line) => line.match(/^([A-Z0-9_]+)=(.*)$/)).filter(Boolean)
    .map((m) => [m[1], m[2].trim().replace(/^(["'])(.*)\1$/, '$2')]));

const base = (env.HANDBOOK_SHOTS_URL || env.APP_URL || '').replace(/\/$/, '');
if (!/^https?:\/\/(localhost|127\.0\.0\.1|\[::1\]|[a-z0-9.-]+\.(localhost|test))(:\d+)?(\/|$)/i.test(base)) {
    throw new Error('Set HANDBOOK_SHOTS_URL in .env to a local address such as http://localhost/your-app/public');
}
if (!env.HANDBOOK_SHOTS_EMAIL || !env.HANDBOOK_SHOTS_PASSWORD) {
    throw new Error('Set HANDBOOK_SHOTS_EMAIL and HANDBOOK_SHOTS_PASSWORD in .env');
}

const browserPath = [
    env.HANDBOOK_SHOTS_BROWSER,
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    '/usr/bin/google-chrome',
].find((candidate) => candidate && fs.existsSync(candidate));
if (!browserPath) throw new Error('No browser found: set HANDBOOK_SHOTS_BROWSER in .env');

const shots = JSON.parse(fs.readFileSync(path.join(here, 'shots.json'), 'utf8'))
    .filter((shot) => !only || shot.file === only);
if (!shots.length) throw new Error(`No shot named ${only}`);

async function clearField(page, selector) {
    await page.$eval(selector, (field) => {
        field.value = '';
        field.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Run after every page load: hide prompts and the cursor, and close dropdowns opened on focus. */
async function prepare(page) {
    await page.addStyleTag({ content: 'aside[x-data^="passkeySetupPrompt"],[data-pwa-install]{display:none!important} *{caret-color:transparent!important}' });
    await page.evaluate(() => document.activeElement?.blur());
    await page.mouse.click(5, 880);
    await page.keyboard.press('Escape');
    await sleep(300);
}
const browser = await puppeteer.launch({
    executablePath: browserPath,
    headless: true,
    userDataDir: path.join(here, '.profile'),
    args: ['--no-first-run', '--no-default-browser-check'],
    defaultViewport: { width: 1366, height: 900, deviceScaleFactor: 1 },
});

let failed = 0;
try {
    const page = await browser.newPage();
    // A typed draft makes pages ask before leaving; let the tool move on.
    page.on('dialog', (dialog) => dialog.accept());
    await page.goto(`${base}/login`, { waitUntil: 'networkidle0' });
    if (await page.$('input[name=password]')) {
        await page.type('input[name=email]', env.HANDBOOK_SHOTS_EMAIL);
        await page.type('input[name=password]', env.HANDBOOK_SHOTS_PASSWORD);
        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('form button[type=submit]')]);
    }
    if (page.url().includes('/login')) throw new Error('Sign-in failed: check the HANDBOOK_SHOTS account');

    for (const shot of shots) {
        try {
            await page.goto(base + shot.url, { waitUntil: 'networkidle0' });
            await prepare(page);

            for (const step of shot.steps ?? []) {
                if (step.href) {
                    // Follow the data-href of the first matching row.
                    const href = await page.$eval(step.href, (element) => element.dataset.href);
                    await page.goto(href, { waitUntil: 'networkidle0' });
                    await prepare(page);
                }
                if (step.click) {
                    // "text" matches the whole label; "contains" allows extra hidden text such as a loading label.
                    const label = step.text ?? step.contains;
                    const match = step.text ? `normalize-space(.)=${JSON.stringify(label)}` : `contains(normalize-space(.), ${JSON.stringify(label)})`;
                    const handle = label
                        ? await page.waitForSelector(`::-p-xpath(//${step.click}[${match}])`, { visible: true, timeout: 8000 })
                        : await page.waitForSelector(step.click, { visible: true, timeout: 8000 });
                    if (step.nav) {
                        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), handle.click()]);
                        await prepare(page);
                    } else {
                        await handle.click();
                    }
                }
                // Typing only fills a field; nothing is submitted.
                if (step.type) {
                    await clearField(page, step.into);
                    await page.type(step.into, step.type);
                }
                await sleep(step.wait ?? 600);
            }

            if (await page.$('::-p-xpath(//h1[normalize-space(.)="Access Denied"])')) throw new Error('Access Denied: grant the account this page');
            const file = path.join(outDir, shot.book, shot.slug, shot.file);
            fs.mkdirSync(path.dirname(file), { recursive: true });
            if (shot.selector) {
                const element = await page.waitForSelector(shot.selector, { visible: true, timeout: 8000 });
                await element.screenshot({ path: file });
            } else {
                await page.screenshot({ path: file, fullPage: !!shot.full });
            }
            // Remove typed drafts so they are not kept for the next run.
            for (const step of shot.steps ?? []) if (step.type) await clearField(page, step.into);
            console.log('ok  ', `${shot.book}/${shot.slug}/${shot.file}`);
        } catch (error) {
            failed++;
            console.log('FAIL', `${shot.book}/${shot.slug}/${shot.file}`, error.message.split('\n')[0]);
        }
    }
} finally {
    await browser.close();
}
process.exitCode = failed ? 1 : 0;
