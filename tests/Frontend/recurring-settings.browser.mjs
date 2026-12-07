import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const render = values => execFileSync('php', ['tests/Frontend/recurring-settings-fixture.php', JSON.stringify(values)], { encoding: 'utf8' });
const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8'));
const css = readFileSync('public/build/' + manifest['resources/css/app.css'].file, 'utf8');
const browser = await chromium.launch({ ...(process.env.PLAYWRIGHT_CHANNEL === 'none' ? {} : { channel: process.env.PLAYWRIGHT_CHANNEL || 'msedge' }), headless: true });
try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    await page.route('**/*', route => route.fulfill({ json: [] }));
    const load = async values => {
        await page.goto('about:blank');
        // Preserve the entire production DOM and inline scripts. External libraries
        // unrelated to Settings are blocked; Alpine is the installed project version.
        const html = render(values).replace(/<script\b[^>]*\bsrc=[^>]*><\/script>/gi, '').replace(/<link\b[^>]*>/gi, '');
        await page.setContent(html);
        await page.addStyleTag({ content: css + '\n[x-cloak]{display:none!important}' });
        await page.addScriptTag({ content: readFileSync('resources/js/agreement-breakdown.js', 'utf8').replaceAll('export function ', 'function ') + '\nwindow.agreementBreakdown = agreementBreakdown;' });
        await page.addScriptTag({ path: 'node_modules/alpinejs/dist/cdn.js' });
        await page.getByRole('button', { name: 'Invoice', exact: true }).click();
        await page.getByRole('heading', { name: 'Recurring Invoice Settings', exact: true }).waitFor({ state: 'visible' });
    };
    await load({ recurring_type: 'both' });
    if (process.argv.includes('--diagnose')) {
        console.log(JSON.stringify({ errors, recurringState: await page.locator('form').filter({ hasText: 'Recurring Invoice Settings' }).getAttribute('x-data') }, null, 2));
    } else {
        // Two independent cards on the Invoice tab: recurring generation, and the due date every invoice uses.
        const form = page.locator('form').filter({ hasText: 'Recurring Invoice Settings' });
        const dueForm = page.locator('form').filter({ has: page.locator('[name="due_date_config[days]"]') });
        const type = form.locator('[name="due_date_config[recurring_type]"]').locator('..');
        const offset = form.locator('[name="due_date_config[recurring_feq_days]"]');
        const due = dueForm.locator('[name="due_date_config[days]"]');
        assert.equal(await form.locator('[name="due_date_config[days]"]').count(), 0);
        assert.equal(await form.getByRole('button', { name: 'Enable Edit', exact: true }).isVisible(), true);
        assert.equal(await dueForm.getByRole('button', { name: 'Enable Edit', exact: true }).isVisible(), true);
        assert.equal(await due.isDisabled(), true);
        assert.equal(await type.locator('input[type=text]').isDisabled(), true);
        assert.equal(await offset.isVisible(), true);
        assert.equal(await offset.isDisabled(), true);
        await form.getByRole('button', { name: 'Enable Edit', exact: true }).click();
        // Editing one card leaves the other locked.
        assert.equal(await due.isDisabled(), true);
        const choose = async (field, label) => {
            const select = form.locator(`[name="due_date_config[${field}]"]`).locator('..');
            await select.locator('input[type=text]').click();
            await select.getByText(label, { exact: true }).click();
        };
        for (const [label, visible] of [['Manual', false], ['Auto', true], ['Both', true]]) {
            await choose('recurring_type', label);
            await page.waitForFunction(({visible}) => !!document.querySelector('#recurring_feq_days').offsetParent === visible, {visible});
        }
        await choose('recurring_feq', 'After');
        const capture = async () => page.evaluate(() => {
            window.submissions = [];
            document.addEventListener('submit', event => {
                event.preventDefault();
                window.submissions.push(Object.fromEntries(new FormData(event.target)));
            }, true);
        });
        await capture();
        for (const invalid of ['-1', '32', '1.5']) {
            await offset.fill(invalid);
            await offset.press('Enter');
            await form.getByRole('button', { name: 'Save Recurring Invoice Settings' }).click();
            assert.equal(await offset.evaluate(el => el.validity.valid), false);
            assert.equal(await page.evaluate(() => submissions.length), 0);
        }
        for (const valid of ['0', '31']) {
            await offset.fill(valid);
            assert.equal(await offset.evaluate(el => el.validity.valid), true);
        }
        await offset.press('Enter');
        const recurring = await page.evaluate(() => submissions.at(-1));
        assert.equal(recurring['due_date_config[days]'], undefined);
        assert.equal(recurring['due_date_config[recurring_feq_days]'], '31');
        assert.equal(recurring['due_date_config[recurring_type]'], 'both');
        assert.equal(recurring.tab, 'invoice');

        await dueForm.getByRole('button', { name: 'Enable Edit', exact: true }).click();
        assert.equal(await due.isDisabled(), false);
        await due.fill('366');
        await due.press('Enter');
        await dueForm.getByRole('button', { name: 'Save Due Date' }).click();
        assert.equal(await page.evaluate(() => submissions.length), 1);
        await due.fill('32');
        await due.press('Enter');
        const dueSubmitted = await page.evaluate(() => submissions.at(-1));
        assert.equal(dueSubmitted['due_date_config[days]'], '32');
        assert.equal(dueSubmitted['due_date_config[recurring_type]'], undefined);
        assert.equal(dueSubmitted.tab, 'invoice');

        const saved = Object.fromEntries(Object.entries({ ...recurring, ...dueSubmitted }).filter(([key]) => key.startsWith('due_date_config[')).map(([key,value]) => [key.slice(16,-1),value]));
        await load(saved);
        await capture();
        assert.equal(await due.inputValue(), '32');
        assert.equal(await offset.inputValue(), '31');
        assert.equal(await due.isDisabled(), true);
        assert.equal(await offset.isVisible(), true);
        assert.equal(await form.locator('[name="due_date_config[recurring_feq]"]').inputValue(), 'after');
        await form.getByRole('button', { name: 'Enable Edit', exact: true }).click();
        await form.getByRole('button', { name: 'Save Recurring Invoice Settings' }).click();
        assert.deepEqual(await page.evaluate(() => submissions.at(-1)), recurring);
        // Other layout widgets need app.js, which this harness does not load: check only errors from these two cards.
        assert.deepEqual(errors.filter(message => /recurring|editingDueDate|due_date|section-edit/i.test(message)), []);
        console.log('PASS full Settings Blade: Invoice tab, separate recurring and due date cards, edit locks, modes, validation, payloads and persisted re-render.');
        console.log('Console: no errors from the invoice cards.');
    }
} finally { await browser.close(); }
