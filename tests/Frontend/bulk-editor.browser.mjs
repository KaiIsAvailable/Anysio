import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { execFileSync, spawn } from 'node:child_process';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import assert from 'node:assert/strict';

mkdirSync('.tmp/bulk-browser', { recursive: true });
const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8'));
const css = readFileSync('public/build/' + manifest['resources/css/app.css'].file, 'utf8');
const scripts = ['bulk-import-keys.js', 'bulk-excel-file.js', 'tenant-name-import.js', 'owner-excel-import.js', 'property-excel-import.js', 'bulk-editor.js', 'tenant-bulk-editor.js', 'owner-bulk-editor.js', 'property-bulk-editor.js', 'bulk-grid-navigation.js', 'form-validation.js']
    .map(file => readFileSync('resources/js/' + file, 'utf8').replace(/^import .*;$/gm, '').replace(/export (async )?function /g, '$1function ').replace(/export const /g, 'const ')).join('\n');
const alpine = readFileSync('node_modules/alpinejs/dist/cdn.js', 'utf8');
const requestedModules = process.argv.slice(2);
const modules = ['owner', 'tenant', 'property', 'form', 'owner-create', 'owner-edit'].filter(module => !requestedModules.length || requestedModules.includes(module));
const paths = {};
for (const module of modules) {
    const fixture = execFileSync('php', ['tests/Frontend/bulk-editor-fixture.php', module], { encoding: 'utf8' });
    paths[module] = resolve('.tmp/bulk-browser/' + module + '.html');
    writeFileSync(paths[module], `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>${css}\n[x-cloak]{display:none!important}</style><script>window.browserErrors=[];window.addEventListener('error',e=>browserErrors.push(e.message));${scripts}\nwindow.formValidation={focusFormErrors,focusInvalidForm};enableBulkGridNavigation();document.addEventListener('alpine:init',()=>{Alpine.data('ownerBulkEditor',ownerBulkEditor);Alpine.data('tenantBulkEditor',tenantBulkEditor);Alpine.data('propertyBulkEditor',propertyBulkEditor);});</script></head><body>${fixture}<script>${alpine}</script></body></html>`);
}
const browser = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', ['--headless', '--disable-gpu', '--no-first-run', '--remote-debugging-port=9242', '--user-data-dir=' + resolve('.tmp/bulk-browser/edge'), 'about:blank'], { windowsHide: true, stdio: 'ignore' });
let ws;
try {
    let tabs;
    for (let i=0;i<50;i++) { try { tabs=await (await fetch('http://127.0.0.1:9242/json/list')).json(); break; } catch { await new Promise(r=>setTimeout(r,100)); } }
    assert.ok(tabs, 'Browser did not start');
    ws=new WebSocket(tabs.find(tab=>tab.type==='page').webSocketDebuggerUrl);
    await new Promise(r=>ws.addEventListener('open',r,{once:true}));
    let next=1; const pending=new Map();
    ws.addEventListener('message',event=>{const result=JSON.parse(event.data);if(result.id){pending.get(result.id)?.(result);pending.delete(result.id);}});
    const call=(method,params={})=>new Promise(r=>{const id=next++;pending.set(id,r);ws.send(JSON.stringify({id,method,params}));});
    const evaluate=async expression=>{const response=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});assert.equal(response.result?.exceptionDetails,undefined,JSON.stringify(response));return response.result?.result?.value;};
    const chooseOption = async (selector, label) => {
        await evaluate(`document.querySelector(${JSON.stringify(selector)} + ' input[type=text]').click()`);
        await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
        await evaluate(`Array.from(document.querySelectorAll(${JSON.stringify(selector)} + ' li')).find(option => option.textContent.trim() === ${JSON.stringify(label)}).click()`);
    };
    await call('Page.enable');
    for (const module of modules) {
        await call('Emulation.setDeviceMetricsOverride',{width:1440,height:950,deviceScaleFactor:1,mobile:false});
        await call('Page.navigate',{url:pathToFileURL(paths[module]).href});
        for(let i=0;i<50;i++){if(await evaluate("!!window.Alpine && !!document.querySelector('[x-ref=bulkSheet], #validation-fixture, form')?._x_dataStack"))break;await new Promise(r=>setTimeout(r,100));}
        await new Promise(r=>setTimeout(r,150));
        assert.deepEqual(await evaluate('browserErrors'), [], module);
        if (module === 'owner-create' || module === 'owner-edit') {
            await call('Emulation.setDeviceMetricsOverride',{width:390,height:650,deviceScaleFactor:1,mobile:true});
            await evaluate("window.actionBottom = () => document.querySelector('form button[type=submit]').parentElement.getBoundingClientRect().bottom; window.scrollTo(0, 0)");
            assert.equal(await evaluate('Math.abs(actionBottom() - innerHeight) < 2'), true);
            await evaluate('window.scrollTo(0, 300)');
            assert.equal(await evaluate('scrollY > 0 && Math.abs(actionBottom() - innerHeight) < 2'), true);
            await evaluate('window.scrollTo(0, 50)');
            assert.equal(await evaluate('scrollY < 300 && Math.abs(actionBottom() - innerHeight) < 2'), true);
            assert.equal(await evaluate("document.querySelector('[name=phone_contact_name], [name=phone_relationship]') === null"), true);
            assert.equal(await evaluate("document.querySelector('form button[type=submit]').textContent.trim()"), 'Save Owner');
            assert.equal(await evaluate("Array.from(document.querySelectorAll('form a')).some(link => link.textContent.trim() === 'Cancel')"), true);
            await evaluate("document.querySelector('[x-ref=addPhone]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.deepEqual(await evaluate("Array.from(document.querySelector('[x-ref=phoneRows]').querySelectorAll('label'), label => label.textContent.trim())"), ['Name', 'Relationship', 'Phone']);
            assert.equal(await evaluate("document.activeElement.name"), 'additional_phones[0]');
            await evaluate("document.activeElement.value = '0190000001'; document.activeElement.dispatchEvent(new Event('input', { bubbles: true }))");
            await evaluate("const extraName = document.querySelector('[name=\"additional_phone_details[0][name]\"]'); extraName.value = 'Jamie'; extraName.dispatchEvent(new Event('input', { bubbles: true }))");
            await evaluate("document.querySelector('[x-ref=addPhone]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await evaluate("document.querySelector('button[aria-label=\"Remove additional phone number 2\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await evaluate("document.querySelector('[name=name]').value='Name Only Owner';document.querySelector('[name=name]').dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('[name=email]').value='owner@example.test'");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            const invalid = await evaluate("Array.from(document.querySelector('form').elements).filter(field=>field.willValidate&&!field.validity.valid).map(field=>({name:field.name,required:field.required,message:field.validationMessage}))");
            assert.equal(await evaluate("document.querySelector('form').checkValidity()"), true, JSON.stringify(invalid));
            assert.equal(await evaluate("document.querySelector('[name=ic_number]').required || document.querySelector('[name=phone]').required"), false);
            await evaluate("window.submittedOwnerForm=false;document.querySelector('form').addEventListener('submit',event=>{event.preventDefault();window.submittedOwnerForm=true;window.ownerFormPayload=Object.fromEntries(new FormData(event.target));});document.querySelector('button[type=submit]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('submittedOwnerForm'), true, module);
            for (const field of ['ic_number','phone','gender']) assert.equal(await evaluate('ownerFormPayload['+JSON.stringify(field)+']'), '', field);
            assert.equal(await evaluate("ownerFormPayload['additional_phones[0]']"), '0190000001');
            assert.equal(await evaluate("ownerFormPayload['additional_phone_details[0][name]']"), 'Jamie');
            assert.equal(await evaluate("'additional_phones[1]' in ownerFormPayload"), false);
            assert.deepEqual(await evaluate('browserErrors'), [], module);
            continue;
        }
        if (module === 'form') {
            assert.equal(await evaluate('document.activeElement.name'), 'floor', 'Laravel errors receive initial focus');
            for (const floor of ['G', '0', '-2', '12']) {
                assert.equal(await evaluate(`(()=>{const field=document.querySelector('[name=floor]');field.value=${JSON.stringify(floor)};return field.checkValidity();})()`), true);
            }
            await evaluate("document.querySelector('[name=floor]').value='1.5';document.querySelector('button[type=submit]').click()");
            await evaluate('new Promise(resolve => queueMicrotask(resolve))');
            assert.equal(await evaluate('document.activeElement.name'), 'floor');
            await evaluate("document.querySelector('[name=floor]').value='G';document.querySelector('button[type=submit]').click()");
            await evaluate('new Promise(resolve => queueMicrotask(resolve))');
            assert.equal(await evaluate('document.activeElement.name'), 'room_no');
            assert.equal(await evaluate("Alpine.$data(document.querySelector('form')).loading"), false);
            await evaluate("formValidation.focusFormErrors(document.querySelector('form'),['owner_id'])");
            assert.equal(await evaluate("document.activeElement.closest('[x-data]').querySelector('[name=owner_id]').value"), 'owner-choice');
            assert.deepEqual(await evaluate('browserErrors'), []);
            continue;
        }
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true);
        assert.equal(await evaluate("document.querySelectorAll('[data-bulk-grid-row]').length"),module === 'property' ? 4 : 2);
        if (module === 'owner' || module === 'tenant') {
            assert.equal(await evaluate(`(() => {
                const importButton = Array.from(document.querySelectorAll('button')).find(button => button.textContent.trim() === 'Import Excel');
                const searchForm = document.querySelector('[name=search]').form;
                const importBounds = importButton.getBoundingClientRect();
                const searchBounds = searchForm.getBoundingClientRect();
                return searchBounds.top > importBounds.bottom && Math.abs(searchBounds.right - importBounds.right) < 2;
            })()`), true, module + ' search sits below Import Excel and aligns right');
            await evaluate("window.contactToggle = document.querySelector('[data-contact-picker-toggle]'); contactToggle.dispatchEvent(new MouseEvent('mouseenter')); contactToggle.focus({ preventScroll: true })");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("contactToggle.getAttribute('aria-expanded')"), 'false');
            await evaluate('contactToggle.click()');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("contactToggle.getAttribute('aria-expanded')"), 'true');
            await evaluate("contactToggle.dispatchEvent(new MouseEvent('mouseleave'))");
            await new Promise(resolve => setTimeout(resolve, 220));
            assert.equal(await evaluate("contactToggle.getAttribute('aria-expanded')"), 'true');
            await evaluate('contactToggle.click()');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("contactToggle.getAttribute('aria-expanded')"), 'false');
        }
        if (module === 'owner') {
            await evaluate("window.ownerPhoneCell = document.querySelector('[data-error-field=phone]'); window.ownerPhoneInput = ownerPhoneCell.querySelector('input'); ownerPhoneCell.querySelector('[aria-label=\"Add owner phone number\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("ownerPhoneInput.value === '' && document.activeElement === ownerPhoneInput"), true);
            await evaluate("ownerPhoneInput.value = '0190000020'; ownerPhoneInput.dispatchEvent(new Event('input', { bubbles: true }))");
            assert.equal(await evaluate("ownerPhoneCell.querySelector('[data-owner-phone-detail]') === null"), true);
            await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Edit owner phone contact details\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await evaluate("const detail = ownerPhoneCell.querySelector('[data-owner-phone-detail=name]'); detail.value = 'Jamie'; detail.dispatchEvent(new Event('input', { bubbles: true }))");
            await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Edit owner phone contact details\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("ownerPhoneCell.querySelector('[data-owner-phone-detail]') === null"), true);
            await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Show all owner phone numbers\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Show all owner phone numbers\"]').textContent.trim()"), '3/3');
            await evaluate("Array.from(document.querySelectorAll('[aria-label=\"All owner phone numbers\"] button')).find(button => button.textContent.includes('0190000010')).click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('ownerPhoneInput.value'), '0190000010');
            assert.deepEqual(await evaluate("Alpine.$data(document.querySelector('[x-ref=bulkSheet]')).submissionRows()[0].additionalPhones"), ['0190000010', '0190000020']);
            assert.equal(await evaluate("Alpine.$data(document.querySelector('[x-ref=bulkSheet]')).submissionRows()[0].additionalPhoneDetails[1].name"), 'Jamie');
            await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Previous owner phone number\"]').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('ownerPhoneInput.value'), '0123456789');
            assert.equal(await evaluate("ownerPhoneCell.querySelector('[aria-label=\"Edit owner phone contact details\"]').getClientRects().length"), 0);
            await evaluate("Alpine.$data(document.querySelector('[x-ref=bulkSheet]')).rows[0].changed = false");
            await evaluate("Alpine.$data(document.querySelector('[x-ref=bulkSheet]')).gridReady = false");
            await evaluate('new Promise(resolve => setTimeout(resolve, 50))');
            assert.equal(await evaluate("document.querySelector('[x-ref=gridViewport] [data-bulk-initial-loading]').getClientRects().length > 0"), true);
            assert.equal(await evaluate("document.querySelector('[x-ref=bulkSheet] h1').getClientRects().length > 0 && document.querySelector('form button[type=submit]').getClientRects().length > 0"), true);
            assert.equal(await evaluate("document.querySelector('[data-field=name]').getClientRects().length"), 0);
            await evaluate("Alpine.$data(document.querySelector('[x-ref=bulkSheet]')).gridReady = true");
            await evaluate('new Promise(resolve => setTimeout(resolve, 50))');
            assert.equal(await evaluate("getComputedStyle(document.querySelector('[data-bulk-initial-loading]')).display"), 'none');
            await evaluate("window.entryEmail = document.querySelectorAll('[data-field=email]')[1]; entryEmail.focus(); entryEmail.value = 'OWNER@example.test'; entryEmail.dispatchEvent(new Event('input', { bubbles: true }))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('document.activeElement === entryEmail'), true);
            assert.equal(await evaluate("document.querySelectorAll('[data-error-field=email][data-duplicate=true]').length"), 2);
            assert.equal(await evaluate("getComputedStyle(entryEmail).backgroundColor"), 'rgb(254, 243, 199)');
            await evaluate("entryEmail.value = ''; entryEmail.dispatchEvent(new Event('input', { bubbles: true }))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("document.querySelectorAll('[data-duplicate=true]').length"), 0);
            await evaluate("const sheet = Alpine.$data(document.querySelector('[x-ref=bulkSheet]')); sheet.rows.splice(1, 1)");
        }
        if (module !== 'tenant') {
            await evaluate("window.editor=Alpine.$data(document.querySelector('[x-ref=bulkSheet]'))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("document.querySelector('[data-error-field=state] input[type=text]').value"), 'Perak');
            assert.equal(await evaluate("document.querySelectorAll('[data-error-field=state] li span').length"), 0);
            await chooseOption('[data-error-field=state]', 'Selangor');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.rows[0].state'), 'Selangor');
            assert.equal(await evaluate("document.querySelector('[data-error-field=state] input[type=text]').value"), 'Selangor');
            assert.equal(await evaluate('editor.submissionRows()[0].state'), 'Selangor');
            assert.equal(await evaluate("document.querySelectorAll('[data-error-field=state] li span').length"), 0);
            await chooseOption('[data-error-field=state]', 'Perak');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await evaluate('editor.rows[0].changed = false; editor.persistDraft()');
            if (module === 'owner') {
                await chooseOption('[data-error-field=state]', 'Not specified');
                await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
                assert.equal(await evaluate('editor.rows[0].state'), '');
                assert.equal(await evaluate('editor.submissionRows()[0].state'), '');
                await chooseOption('[data-error-field=state]', 'Perak');
                await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
                await evaluate('editor.rows[0].changed = false; editor.persistDraft()');
            }
        }
        if (module === 'property') {
            await evaluate("window.editor=Alpine.$data(document.querySelector('[x-ref=bulkSheet]'))");
            assert.equal(await evaluate('editor.hasChanges()'), false);
            assert.equal(await evaluate("document.querySelector('[data-error-field=propertyType] input[type=text]').value"), 'Condo / Apartment');
            await chooseOption('[data-error-field=ownerId]', 'No owner');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.rows[0].ownerId'), '');
            await chooseOption('[data-error-field=propertyType]', 'Landed House');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.rows[0].propertyType'), 'Landed');
            assert.equal(await evaluate("document.querySelector('[data-error-field=propertyType] input[type=text]').value"), 'Landed House');
            assert.equal(await evaluate("editor.submissionRows()[0].ownerId === '' && editor.submissionRows()[0].propertyType === 'Landed'"), true);
            await evaluate("window.newProperty=editor.visibleRows('property').find(row=>row.isNew);Object.assign(newProperty,{name:'New Property',ownerId:'owner-choice',ownerIdSelection:['owner-choice'],propertyType:'Condo',propertyTypeSelection:['Condo'],address:'Main Street',postcode:'01234',city:'Ipoh',state:'Perak',stateSelection:['Perak']});editor.markChanged(newProperty);editor.switchEntity('unit')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await chooseOption('[role=tabpanel][aria-label=Units] [data-error-field=parentKey]', 'New Property');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("editor.visibleRows('unit')[0].parentKey"),await evaluate('newProperty.key'));
            await evaluate("window.newUnit=editor.visibleRows('unit')[0];newUnit.unitNo='A-02';editor.markChanged(newUnit,'unitNo')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            writeFileSync('.tmp/bulk-browser/units-desktop.png', Buffer.from((await call('Page.captureScreenshot',{format:'png'})).result.data,'base64'));
            await evaluate("editor.switchEntity('room')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await chooseOption('[role=tabpanel][aria-label=Rooms] [data-error-field=parentKey]', 'New Property > A-02');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("editor.visibleRows('room')[0].parentKey"),await evaluate('newUnit.key'));
            await evaluate("Object.assign(editor.visibleRows('room')[0],{roomNo:'101',roomType:'Single'});editor.markChanged(editor.visibleRows('room')[0])");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            writeFileSync('.tmp/bulk-browser/rooms-desktop.png', Buffer.from((await call('Page.captureScreenshot',{format:'png'})).result.data,'base64'));
            await evaluate("editor.switchEntity('property')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("editor.submissionRows().filter(row=>row.action==='create').length"),3);
            await evaluate("newProperty.name='';newUnit.floor='1.5';editor.visibleRows('room')[0].roomType='';editor.switchEntity('room');editor.validateBeforeSave(document.querySelector('form'))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.activeEntity'), 'property');
            assert.equal(await evaluate("document.activeElement.closest('[data-error-field]').dataset.errorField"), 'name');
            assert.equal(await evaluate("Array.from(document.querySelectorAll('[role=tab] [aria-label=\"Validation errors\"]')).filter(el=>el.getClientRects().length).length"), 3);
            await evaluate("newProperty.name='New Property';newUnit.floor='G';editor.visibleRows('room')[0].roomType='Single';editor.validateBeforeSave(document.querySelector('form'))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("Array.from(document.querySelectorAll('[role=tab] [aria-label=\"Validation errors\"]')).filter(el=>el.getClientRects().length).length"), 0);
            await evaluate("newProperty.submittedIndex=0;newUnit.submittedIndex=1;editor.visibleRows('room')[0].submittedIndex=2;editor.applyServerErrors({'rows.2.roomNo':['Duplicate room number']})");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.activeEntity'), 'room');
            assert.equal(await evaluate("document.activeElement.closest('[data-error-field]').dataset.errorField"), 'roomNo');
            await evaluate('editor.fieldErrors={}');
            for (const entity of ['property', 'unit', 'room']) {
                await evaluate(`editor.switchEntity('${entity}');for(let i=0;i<70;i++){editor.rows.splice(editor.rows.length-1,0,editor.makeRow({entity:'${entity}',key:'sticky-${entity}-'+i,name:'Existing',unitNo:'A-'+i,roomNo:'R-'+i}));}`);
                await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
                await evaluate("document.querySelector('[x-ref=gridViewport]').scrollTop=250;document.querySelector('[x-ref=gridViewport]').scrollLeft=90");
                await evaluate('new Promise(resolve => requestAnimationFrame(resolve))');
                assert.equal(await evaluate("(()=>{const viewport=document.querySelector('[x-ref=gridViewport]').getBoundingClientRect();const table=Array.from(document.querySelectorAll('[data-bulk-grid]')).find(el=>el.getClientRects().length);const header=table.querySelector('thead').getBoundingClientRect();const column=table.querySelector('thead tr:nth-child(2) th').getBoundingClientRect();const cell=table.querySelector('[data-error-field]').getBoundingClientRect();return Math.abs(header.top-viewport.top)<2&&Math.abs(column.left-cell.left)<2&&Math.abs(column.width-cell.width)<2;})()"), true, entity + ' sticky header stays aligned');
                assert.equal(await evaluate("document.querySelector('[role=tablist]').getBoundingClientRect().bottom<=document.querySelector('[x-ref=gridViewport]').getBoundingClientRect().top+1"), true);
            }
            await evaluate("editor.switchEntity('property')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            writeFileSync('.tmp/bulk-browser/properties-desktop.png', Buffer.from((await call('Page.captureScreenshot',{format:'png'})).result.data,'base64'));
        } else {
        assert.equal(await evaluate("!!document.querySelector('[data-error-field=accountNumber] input')"),true);
        await evaluate("document.querySelector('[data-field=name]').focus()");
        await call('Input.dispatchKeyEvent',{type:'keyDown',key:'ArrowRight',code:'ArrowRight'});
        assert.equal(await evaluate('document.activeElement.dataset.field'),'email');
        await evaluate("window.editor=Alpine.$data(document.querySelector('[x-ref=bulkSheet]'));editor.rows[0].phone='0012-345';editor.markChanged(editor.rows[0],'phone')");
        await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
        assert.equal(await evaluate('editor.rows[0].phone'),'0012345');
        if(module==='owner') {
            await evaluate("window.nameOnlyRow=editor.rows.at(-1);nameOnlyRow.name='Name only owner';editor.markChanged(nameOnlyRow,'name')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            const invalidNameOnlyFields = await evaluate("Array.from(document.querySelector('[name=rows_json]').form.querySelectorAll('input:invalid,select:invalid,textarea:invalid')).map(field=>({field:field.closest('[data-error-field]')?.dataset.errorField,required:field.required,message:field.validationMessage}))");
            assert.equal(await evaluate("editor.validateBeforeSave(document.querySelector('[name=rows_json]').form)"),true,JSON.stringify(invalidNameOnlyFields));
            await evaluate('editor.remove(nameOnlyRow)');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            await evaluate("Alpine.$data(document.querySelector('[data-error-field=gender] [x-modelable]')).toggleOption({value:'',label:'Not provided'})");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.rows[0].gender'), '');

            await evaluate("editor.rows[0].bankName='Bank';editor.rows[0].accountHolder='Owner';editor.rows[0].accountNumber='00123456789';editor.markChanged(editor.rows[0],'accountNumber')");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("sessionStorage.getItem('owner-fixture').includes('00123456789')"),false);
            assert.equal(await evaluate("document.body.textContent.includes('Emergency Contacts')"),false);
            writeFileSync('.tmp/bulk-browser/owners-desktop.png', Buffer.from((await call('Page.captureScreenshot',{format:'png'})).result.data,'base64'));
        }
        }
        // A long sheet reproduces the transition from the pinned entry to a regular row.
        await evaluate("editor=Alpine.$data(document.querySelector('[x-ref=bulkSheet]'));for(let i=0;i<70;i++){const entry=editor.rows.findIndex(row=>row.isNew&&(!row.entity||row.entity==='property')&&editor.isEntryRow(row));editor.rows.splice(entry,0,editor.makeRow({key:'existing-'+i,name:'Existing '+i}));}document.querySelector('[x-ref=gridViewport]').scrollTop=0");
        await new Promise(r=>setTimeout(r,80));
        await evaluate("window.entryField=Array.from(document.querySelectorAll('[data-field=name]')).at(-1);entryField.focus();window.enteredKey=entryField.closest('[data-bulk-row-body]').dataset.bulkRowBody");
        await call('Input.insertText',{text:'New record'});
        await new Promise(r=>setTimeout(r,120));
        assert.equal(await evaluate('document.activeElement === entryField'),true);
        assert.equal(await evaluate("(()=>{const rows=editor.visibleRows?editor.visibleRows('property'):editor.rows;return rows.at(-2).key===enteredKey&&rows.at(-1).name==='';})()"),true);
        assert.equal(await evaluate("(()=>{const field=entryField.getBoundingClientRect();const viewport=document.querySelector('[x-ref=gridViewport]').getBoundingClientRect();const blank=Array.from(document.querySelectorAll('[data-bulk-row-body]')).filter(row=>row.getClientRects().length).at(-1).getBoundingClientRect();return field.top>=viewport.top && field.bottom<=blank.top;})()"),true);
        await call('Input.insertText',{text:' continued'});
        assert.equal(await evaluate('entryField.value'),'New record continued');
        await call('Input.dispatchKeyEvent',{type:'keyDown',key:'ArrowRight',code:'ArrowRight'});
        assert.equal(await evaluate("document.activeElement.closest('[data-bulk-row-body]').dataset.bulkRowBody"),await evaluate('enteredKey'));
        if (module === 'owner') {
            await evaluate(`editor.nextCursor = 'next';
                editor.fetchRows = () => new Promise(resolve => { window.finishBatch = resolve; });
                const viewport = document.querySelector('[x-ref=gridViewport]');
                editor.skipLoadScroll = false;
                viewport.scrollTop = viewport.scrollHeight;
                viewport.dispatchEvent(new Event('scroll'));`);
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("document.querySelector('[data-bulk-more-loading]').getClientRects().length > 0"), true);
            assert.equal(await evaluate("document.querySelector('[data-field=name]').getClientRects().length > 0 && document.querySelector('[data-field=name]').matches(':disabled')"), true);
            assert.equal(await evaluate("document.querySelector('form button[type=submit]').matches(':disabled')"), true);
            await evaluate("finishBatch({ rows: [{ key: 'fetched-owner', name: 'Fetched Owner' }], nextCursor: null })");
            for (let i = 0; i < 20 && await evaluate('editor.loadingRows'); i++) await new Promise(resolve => setTimeout(resolve, 30));
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("getComputedStyle(document.querySelector('[data-bulk-more-loading]')).display"), 'none');
            assert.equal(await evaluate("document.querySelector('[data-bulk-row-body=fetched-owner] [data-field=name]').matches(':enabled')"), true);
            await evaluate(`window.searchField = document.querySelector('[name=search]');
                window.lastOwnerSearch = null;
                editor.fetchRows = async ({ search }) => {
                    window.lastOwnerSearch = search;
                    return { rows: search ? [{ key: 'found-owner', name: 'Found Owner' }] : [], nextCursor: null };
                };
                searchField.value = 'Found'; searchField.dispatchEvent(new Event('input', { bubbles: true }));
                searchField.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));`);
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('lastOwnerSearch'), 'Found');
            assert.equal(await evaluate("editor.rows.some(row => row.key === 'found-owner') && editor.rows.some(row => row.key === enteredKey)"), true);
            await evaluate('searchField.nextElementSibling.click()');
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('lastOwnerSearch'), '');
            await evaluate("Array.from(document.querySelectorAll('button')).find(button => button.textContent.trim() === 'Import Excel').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("document.querySelector('#owner_data_excel').getClientRects().length > 0"), true);
            await evaluate(`window.beforeImport = editor.counts().created;
                window.readBulkExcelFile = async () => [
                    ['Name', 'Identification No', 'Contact No.', 'Another Contact', 'Name', 'E-mail'],
                    ['Imported Owner 0', '010203045678', 123456789, '0191234567', 'Additional Contact', 'imported@example.test'],
                    ...Array.from({ length: 574 }, (_, index) => ['Imported Owner ' + (index + 1)]),
                ];
                const input = document.querySelector('#owner_data_excel');
                const files = new DataTransfer();
                files.items.add(new File(['test fixture'], 'owners.xlsx'));
                input.files = files.files;
                input.form.querySelector('button[type=submit]').click();`);
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.counts().created - beforeImport'), 575);
            assert.equal(await evaluate("editor.submissionRows().find(row => row.email === 'imported@example.test').additionalPhoneDetails[0].name"), 'Additional Contact');
            assert.equal(await evaluate("document.querySelector('[data-error-field=phone] p.text-amber-700')?.textContent.includes('leading zero')"), true);
            assert.equal(await evaluate('editor.saving'), false);
        }
        if (module === 'tenant') {
            await evaluate(`window.tenantSearchField = document.querySelector('[name=search]');
                window.lastTenantSearch = null;
                editor.fetchRows = async ({ search }) => {
                    window.lastTenantSearch = search;
                    return { rows: [{ key: 'found-tenant', name: 'Found Tenant', ic: '010203045678' }], nextCursor: null };
                };
                tenantSearchField.value = '010203-04-5678';
                tenantSearchField.dispatchEvent(new Event('input', { bubbles: true }));
                Array.from(tenantSearchField.form.querySelectorAll('button')).find(button => button.textContent.trim() === 'Search').click();`);
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('lastTenantSearch'), '010203-04-5678');
            assert.equal(await evaluate("editor.rows.some(row => row.key === 'found-tenant') && editor.rows.some(row => row.key === enteredKey)"), true);
            await evaluate("Array.from(document.querySelectorAll('button')).find(button=>button.textContent.trim()==='Import Excel').click()");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate("document.querySelector('#tenant_names_excel').getClientRects().length > 0"), true);
            await evaluate("window.beforeImport = editor.counts().created; editor.addImportedTenantNames([['No.', 'Customer Name'], ...Array.from({length:554}, (_,index)=>[index+1, 'Imported Customer '+index])]); window.dispatchEvent(new CustomEvent('close-tenant-name-import'))");
            await evaluate('new Promise(resolve => Alpine.nextTick(resolve))');
            assert.equal(await evaluate('editor.counts().created - beforeImport'), 554);
            assert.equal(await evaluate("editor.rows.at(-1).name"), '');
            assert.equal(await evaluate('editor.saving'), false);
        }
        await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'),true);
        assert.equal(await evaluate("document.querySelector('[x-ref=gridViewport]').scrollWidth > document.querySelector('[x-ref=gridViewport]').clientWidth"),true);
        assert.deepEqual(await evaluate('browserErrors'),[]);
    }
    console.log('Browser checks passed for ' + modules.join(', ') + ' at desktop and mobile widths.');
} finally { ws?.close();browser.kill(); }
