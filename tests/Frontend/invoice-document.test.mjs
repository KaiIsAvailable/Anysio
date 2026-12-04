import test from 'node:test';
import assert from 'node:assert/strict';
import { renderInvoiceColumnRows, applyImageVariables } from '../../resources/js/invoice-document.js';

const vars = { invoice_no: 'IV-26-43327', invoice_effective_date: '01/11/2026', invoice_duedate: '16/11/2026' };

test('statement columns render doc id, dates and amounts in declared order', () => {
    const html = renderInvoiceColumnRows([
        { name: 'Maintenance Fee', description: 'November 2026', amount: '45.50' },
        { name: 'Water', description: '<b>x</b>', amount: 1650 },
    ], 'doc_id, description,effective_date,due_date,amount', vars);

    const cells = [...html.matchAll(/<td[^>]*>([\s\S]*?)<\/td>/g)].map(match => match[1]);
    assert.deepEqual(cells.slice(0, 5), ['IV-26-43327001', 'Maintenance Fee<br><small style="color: #4b5563;">November 2026</small>', '01/11/2026', '16/11/2026', '45.50']);
    assert.equal(cells[5], 'IV-26-43327002');
    assert.equal(cells[9], '16.50');
    assert(html.includes('&lt;b&gt;x&lt;/b&gt;'), 'item text is escaped');
});

test('unknown or empty column lists fall back to the legacy rows', () => {
    assert.equal(renderInvoiceColumnRows([{ amount: '1.00' }], 'bogus', vars), null);
    assert.equal(renderInvoiceColumnRows([{ amount: '1.00' }], '', vars), null);
    assert.match(renderInvoiceColumnRows([], 'description,amount', vars), /colspan="2"[^>]*>No items recorded\./);
});

test('logo images use a valid url and are removed without one', () => {
    const images = [
        { name: 'issuer_company_logo', attrs: {}, removed: false },
        { name: 'owner_company_logo', attrs: {}, removed: false },
        { name: 'tenant_name', attrs: {}, removed: false },
    ].map(image => ({
        ...image,
        getAttribute: () => image.name,
        setAttribute(key, value) { this.attrs[key] = value; },
        remove() { this.removed = true; },
    }));
    applyImageVariables({ querySelectorAll: () => images }, {
        issuer_company_logo: 'https://pms.example.test/storage/logo.png',
        owner_company_logo: 'N/A',
        tenant_name: 'javascript:alert(1)',
    });
    assert.equal(images[0].attrs.src, 'https://pms.example.test/storage/logo.png');
    assert.equal(images[1].removed, true);
    assert.equal(images[2].removed, false);
    assert.equal(images[2].attrs.src, undefined);
});
