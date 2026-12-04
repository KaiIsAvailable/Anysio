import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = ['bulk-import-keys.js', 'bulk-excel-file.js', 'owner-excel-import.js', 'bulk-editor.js', 'owner-bulk-editor.js'].map(file => readFileSync(new URL('../../resources/js/' + file, import.meta.url), 'utf8')
    .replace(/^import .*;$/gm, '').replace(/export (async )?function /g, '$1function ').replace(/export const /g, 'const ')).join('\n');

function factory(storage = new Map(), browser = {}) {
    const context = vm.createContext({ URLSearchParams, document: { activeElement: null }, clearTimeout, setTimeout,
        fetch: browser.fetch, window: browser.window, confirm: () => true,
        URL: { createObjectURL: file => 'blob:' + file.name, revokeObjectURL() {} },
        sessionStorage: { getItem: key => storage.get(key) ?? null, setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key) } });
    vm.runInContext(source, context);
    return (rows = [], key = 'owner-draft', canCreate = true, gridConfig = {}) => {
        const editor = context.ownerBulkEditor(rows, canCreate, key, false, 1, null, {}, {}, { rowsUrl: '/owners/bulk-edit', ...gridConfig });
        editor.$nextTick = fn => fn(); editor.$dispatch = () => {}; editor.init(); return editor;
    };
}
const values = { name: 'Owner', phone: '0123456789', ic: '900101145678', gender: 'Male' };

const ownerExcelHeadings = ['Name', 'Identification No', 'Contact No.', 'Another Contact', 'Name', 'E-mail'];

test('owner search keeps unsaved rows and uses the same filter when loading another batch', async () => {
    const requests = [];
    const editor = factory(new Map(), {
        fetch: async url => {
            const query = new URLSearchParams(url.split('?')[1]);
            requests.push(query);
            const rows = query.has('after') ? [{ key: 'match-2', name: 'Match two' }] : [{ key: 'match-1', name: 'Match one' }];
            return { ok: true, json: async () => ({ rows, nextCursor: query.has('after') ? null : 'match-1' }) };
        },
    })([{ key: 'draft', name: 'Unsaved', changed: true }, { key: 'outside', name: 'Outside filter' }]);
    const pending = editor.rows[0];
    await editor.searchRecords({ elements: { search: { value: '  Match  ' } } });
    assert.equal(editor.rows.includes(pending), true);
    assert.equal(editor.rows.some(row => row.key === 'outside'), false);
    assert.equal(editor.rows.some(row => row.key === 'match-1'), true);
    await editor.loadMoreRows();
    assert.equal(requests[0].get('search'), 'Match');
    assert.equal(requests[1].get('search'), 'Match');
    assert.equal(requests[1].get('after'), 'match-1');
    assert.equal(editor.rows.some(row => row.key === 'match-2'), true);
    await editor.searchRecords({ elements: { search: { value: '' } } });
    assert.equal(requests[2].has('search'), false);
    assert.equal(editor.rows.includes(pending), true);
});

test('Excel owner data preserves leading zeros and uses the second Name for the additional contact', async () => {
    const storage = new Map();
    const create = factory(storage, { fetch: () => assert.fail('Import must not upload or save the workbook') });
    const editor = create([{ key: 'saved', name: 'Existing owner' }]);
    await editor.addImportedOwners([
        ownerExcelHeadings,
        [' New owner ', '010203-04-5678', '012-345 6789', '019-1234567', ' Contact Person ', 'owner@example.test'],
        ['Numeric phone', null, 123456789],
        ['', null],
    ]);
    const [owner, numeric] = editor.submissionRows();
    assert.equal(owner.name, 'New owner');
    assert.equal(owner.ic, '010203045678');
    assert.equal(owner.phone, '0123456789');
    assert.equal(owner.email, 'owner@example.test');
    assert.deepEqual(Array.from(owner.additionalPhones), ['0191234567']);
    assert.equal(owner.additionalPhoneDetails[0].name, 'Contact Person');
    assert.equal(owner.additionalPhoneDetails[0].relationship, '');
    assert.equal(numeric.phone, '123456789');
    const restored = create([{ key: 'saved', name: 'Existing owner' }]);
    assert.deepEqual(Array.from(restored.rows[2].importPhoneReview), [0]);
    assert.equal(restored.rows[2].importedExcelRow, 3);
    assert.equal(restored.counts().created, 2);
    assert.equal(restored.hasRowData(restored.rows.at(-1)), false);
});

test('Excel can stage 575 owners and refuses malformed or oversized batches without adding partial rows', async () => {
    const editor = factory()();
    await editor.addImportedOwners([ownerExcelHeadings, ...Array.from({ length: 575 }, (_, index) => ['Owner ' + index])]);
    await assert.rejects(editor.addImportedOwners([ownerExcelHeadings, ...Array.from({ length: 426 }, (_, index) => ['Extra ' + index])]), /1,000/);
    await assert.rejects(editor.addImportedOwners([ownerExcelHeadings, ['Valid'], ['Incomplete', '', '', '', 'Contact']]), /Excel row 3/);
    await assert.rejects(editor.addImportedOwners([['Name'], ['Owner']]), /column order/);
    assert.equal(editor.submissionRows().length, 575);
    const readOnly = factory()([], 'no-create', false);
    await readOnly.addImportedOwners([ownerExcelHeadings, ['Owner']]);
    assert.equal(readOnly.submissionRows().length, 0);
});

test('live owner duplicates cover name, email, IC and phone with account scoping', () => {
    const editor = factory()([
        { key: 'owner-a', identityScope: 'a', ...values },
        { key: 'owner-b', identityScope: 'b', ...values },
        { key: 'owner-c', identityScope: 'a', ic: '123456789012' },
    ]);
    const [first, otherAccount, edited] = editor.rows;
    Object.assign(first, { email: 'owner@example.test' });
    Object.assign(edited, values, { email: 'OWNER@example.test' });
    editor.markChanged(edited, 'ic');
    editor.refreshLiveDuplicates();
    for (const field of ['name', 'email', 'ic', 'phone']) {
        assert.equal(editor.fieldHasDuplicate(first, field), true, field);
        assert.equal(editor.fieldHasDuplicate(edited, field), true, field);
        assert.equal(editor.fieldHasDuplicate(otherAccount, field), false, field);
    }
    edited.removed = true;
    editor.refreshLiveDuplicates();
    assert.equal(editor.fieldHasDuplicate(first, 'ic'), false);
});

test('shared grid distinguishes duplicate cells from other validation errors', () => {
    const editor = factory()();
    const row = editor.rows[0];
    Object.assign(row, values);
    editor.markChanged(row, 'name');
    editor.applyServerErrors({
        'rows.0.ic': ['Row 1: Duplicate value in this batch.'],
        'rows.0.phone': ['Row 1: This value is already used by another record.'],
        'rows.0.email': ['Row 1: The email must be a valid email address.'],
    });

    assert.equal(editor.fieldHasDuplicate(row, 'ic'), true);
    assert.equal(editor.fieldHasDuplicate(row, 'phone'), true);
    assert.equal(editor.fieldHasErrors(row, 'email'), true);
    assert.equal(editor.fieldHasDuplicate(row, 'email'), false);
    editor.markChanged(row, 'phone');
    assert.equal(editor.fieldHasDuplicate(row, 'phone'), false);
    assert.equal(editor.fieldHasDuplicate(row, 'ic'), true);
});

test('state selection preserves existing values, draft changes, and blank optional states', () => {
    const storage = new Map(); const create = factory(storage);
    const editor = create([{ key: 'owner-state', ...values, state: 'Perak' }]);
    assert.deepEqual(Array.from(editor.rows[0].stateSelection), ['Perak']);
    Object.assign(editor.rows[0], { state: 'Selangor', stateSelection: ['Selangor'] }); editor.markChanged(editor.rows[0], 'state');
    assert.equal(editor.submissionRows()[0].state, 'Selangor');
    const restored = create([{ key: 'owner-state', ...values, state: 'Perak' }]);
    assert.deepEqual(Array.from(restored.rows[0].stateSelection), ['Selangor']);
    assert.equal(restored.rows[0].state, 'Selangor');
    restored.rows[0].state = ''; restored.rows[0].stateSelection = []; restored.markChanged(restored.rows[0], 'state');
    assert.equal(restored.submissionRows()[0].state, '');
    assert.equal(restored.isFieldRequired(restored.rows[0], 'state'), false);
});

test('owner grid starts with one blank row and has optional company and bank groups', () => {
    const editor = factory()();
    assert.equal(editor.rows.length, 1);
    assert.equal(editor.hasChanges(), false);
    Object.assign(editor.rows[0], values);
    editor.markChanged(editor.rows[0]);
    assert.equal(editor.rows.length, 2);
    assert.equal(editor.isFieldRequired(editor.rows[0], 'companyName'), false);
    assert.equal(editor.isFieldRequired(editor.rows[0], 'bankName'), false);
    assert.equal(editor.validateBeforeSave({ checkValidity: () => true }), true);
    assert.equal(editor.submissionRows().length, 1);
});

test('partial company or bank requires identifying details and replacement numbers remain optional', () => {
    const editor = factory()(); const row = editor.rows[0];
    Object.assign(row, values, { companyPhone: '0123', bankCode: 'CODE' }); editor.markChanged(row);
    assert.equal(editor.isFieldRequired(row, 'companyName'), true);
    assert.equal(editor.isFieldRequired(row, 'bankName'), true);
    assert.equal(editor.isFieldRequired(row, 'accountHolder'), true);
    assert.equal(editor.isFieldRequired(row, 'accountNumber'), true);
    row.accountLastFour = '1234';
    assert.equal(editor.isFieldRequired(row, 'accountNumber'), false);
});

test('drafts exclude full bank numbers and restore a mandatory replacement warning', () => {
    const storage = new Map(); const create = factory(storage);
    const editor = create([{ key: 'owner-1', ...values, accountLastFour: '5678', bankName: 'Bank', accountHolder: 'Owner' }]);
    editor.rows[0].accountNumber = '00123456789'; editor.markChanged(editor.rows[0]);
    assert.equal(storage.get('owner-draft').includes('00123456789'), false);
    const restored = create([{ key: 'owner-1', ...values, accountLastFour: '5678', bankName: 'Bank', accountHolder: 'Owner' }]);
    assert.equal(restored.rows[0].accountNumber, '');
    assert.equal(restored.rows[0].accountNumberPending, true);
    assert.equal(restored.isFieldRequired(restored.rows[0], 'accountNumber'), true);
});

test('old drafts containing bank numbers are sanitized during restoration', () => {
    const storage = new Map([['owner-draft', JSON.stringify([{ key: 'owner-1', ...values, changed: true, accountNumber: '0099999' }])]]);
    const editor = factory(storage)([{ key: 'owner-1', ...values }]);
    assert.equal(editor.rows[0].accountNumber, '');
    editor.persistDraft();
    assert.equal(storage.get('owner-draft').includes('0099999'), false);
});

test('payload keeps owner and company addresses separate and excludes untouched rows', () => {
    const editor = factory()([{ key: 'owner-1', ...values }]);
    Object.assign(editor.rows[0], { address: 'Owner Street', companyName: 'Company', companyAddress: 'Company Street' });
    editor.markChanged(editor.rows[0]); const row = editor.submissionRows()[0];
    assert.equal(row.address, 'Owner Street'); assert.equal(row.companyAddress, 'Company Street');
    assert.equal(row.action, 'update'); assert.equal(row.id, 'owner-1');
    assert.equal('contacts' in row, false);
    editor.remove(editor.rows[0]);
    assert.equal(editor.submissionRows()[0].action, 'remove');
    assert.equal('name' in editor.submissionRows()[0], false);
});

test('numeric fields preserve leading zeroes and uploads require reselection after draft recovery', () => {
    const storage = new Map(); const create = factory(storage); const editor = create();
    const row = editor.rows[0]; row.phone = '0012 +345'; editor.markChanged(row, 'phone');
    assert.equal(row.phone, '0012345');
    editor.setUpload(row, 'ssmCertificate', { files: [{ name: 'ssm.pdf', type: 'application/pdf' }] });
    assert.equal(editor.isFieldRequired(row, 'companyName'), true);
    const restored = create();
    assert.equal(restored.rows[0].uploadNames.ssmCertificate, 'ssm.pdf');
    assert.equal(restored.rows[0].selectedUploads.ssmCertificate, undefined);
    assert.equal(restored.submissionRows()[0].fileFields[0], 'ssmCertificate');
});

test('valid submissions publish only changed owner payloads', () => {
    const editor = factory()(); Object.assign(editor.rows[0], values); editor.markChanged(editor.rows[0]);
    let payload = '';
    const form = { checkValidity: () => true, querySelector: () => ({ set value(value) { payload = value; } }) };
    editor.prepareSubmission({ currentTarget: form, preventDefault() { assert.fail('Valid submission was blocked'); } });
    assert.equal(editor.saving, true);
    assert.equal(JSON.parse(payload).length, 1);
    assert.equal(JSON.parse(payload)[0].name, 'Owner');
});

test('permissions can disable new entry rows while existing owner rows remain editable', () => {
    const editor = factory()([{ key: 'owner-1', ...values }], 'owner-draft', false);
    assert.equal(editor.rows.length, 1);
    editor.rows[0].name = 'Updated'; editor.markChanged(editor.rows[0]);
    assert.equal(editor.rows.length, 1); assert.equal(editor.counts().updated, 1);
});

test('owners can be entered with a name while IC phone and gender remain optional', () => {
    const editor = factory()(); const row = editor.rows[0];
    row.name = 'Name Only'; editor.markChanged(row);
    for (const field of ['ic', 'phone', 'gender']) assert.equal(editor.isFieldRequired(row, field), false);
    assert.equal(editor.validateBeforeSave({ checkValidity: () => true }), true);
    assert.equal(editor.submissionRows()[0].name, 'Name Only');
});

test('Excel owners already in the grid, repeated in the file or saved are skipped by IC, or by name and phone without an IC', async () => {
    const sent = [];
    const fetch = async (url, options) => {
        assert.equal(url, '/owners/bulk-edit/import-matches');
        sent.push(...JSON.parse(options.body).keys);
        return { ok: true, json: async () => ({ matches: { 'ic:880101015555': 'saved-owner' } }) };
    };
    const editor = factory(new Map(), { fetch })([{ key: 'listed', name: 'Listed Owner', ic: '770101-01-4444', phone: '0123' }], 'owner-draft', true, { importMatchesUrl: '/owners/bulk-edit/import-matches' });
    await editor.addImportedOwners([ownerExcelHeadings,
        ['Someone Else', '770101014444', '0999'], // Same IC as the listed owner.
        [' listed  owner ', null, '012-3'], // Same name and phone as the listed owner.
        ['Saved Owner', '880101-01-5555', '011'],
        ['New Owner', null, '0111'], ['new owner', null, '0111'], ['New Owner', null, '0222'],
    ]);
    assert.deepEqual(JSON.parse(JSON.stringify(editor.rows.filter(row => row.imported).map(row => [row.name, row.phone]))), [['New Owner', '0111'], ['New Owner', '0222']]);
    assert.deepEqual(sent, ['ic:880101015555', 'owner:new owner|0111', 'owner:new owner|0222']);
    assert.equal(editor.importMessage, 'Added 2 owners to the grid. Skipped 1 already saved, 2 already in the grid, 1 repeated in the file.');
});
