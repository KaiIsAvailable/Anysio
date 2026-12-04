import { createBulkEditor } from './bulk-editor';
import { importBulkExcel } from './bulk-excel-file';
import { propertyImportKey, unitImportKey } from './bulk-import-keys';
import { PROPERTY_IMPORT_SHEETS, propertyGroupsFromExcel } from './property-excel-import';

const hierarchyFields = {
    property: ['name', 'ownerId', 'propertyType', 'address', 'postcode', 'city', 'state'],
    unit: ['parentKey', 'unitNo', 'ownerId', 'unitType', 'block', 'floor', 'sqft', 'address', 'postcode', 'city', 'state', 'electricityNo', 'waterNo', 'indahWaterNo'],
    room: ['parentKey', 'roomNo', 'roomType'],
};
const waterFields = ['waterHasMeter', 'waterMeterNumber', 'waterOpeningReading', 'waterOpeningDate'];
export const PROPERTY_SAVE_LIMIT = 1000;
const hierarchyRequired = { property: ['name', 'propertyType'], unit: ['parentKey', 'unitNo'], room: ['parentKey', 'roomNo', 'roomType'] };

export function propertyBulkEditor(initialRows, canCreate = true, draftKey = null, saved = false, firstRow = 1, initialOperation = null, progressConfig = {}, serverErrors = {}, gridConfig = {}) {
    const hierarchical = !!gridConfig.hierarchy;
    const entities = hierarchical ? ['property', 'unit', 'room'] : ['property'];
    const permissions = gridConfig.permissions || { property: { view: true, create: canCreate, edit: true, delete: true } };
    const base = createBulkEditor(initialRows, Object.values(permissions).some(value => value.create), draftKey, saved, firstRow, initialOperation, progressConfig, serverErrors, {
        modalPrefix: 'property-bulk', recordSingular: 'record', preserveDraftKeys: hierarchical,
        removalConfirmation: 'Save all changes? Removing a property or unit also removes its children.',
        draftRestoredMessage: 'Draft restored from this browser tab. Changes have not been saved.', ...gridConfig,
    });
    // Key lookup for parent rows; rebuilt only when rows are added, removed or replaced.
    let rowIndex = { rows: null, length: -1, keys: new Map() };
    return {
        ...base,
        rowByKey(key) {
            const rows = this.rows;
            if (rowIndex.rows !== rows || rowIndex.length !== rows.length) rowIndex = { rows, length: rows.length, keys: new Map(rows.map(row => [row.key, row])) };
            return rowIndex.keys.get(key);
        },
        duplicateFields(row) {
            if (row.entity === 'property') return [['name'], ['address']];
            if (!row.parentKey) return [];
            return [[row.entity === 'unit' ? 'unitNo' : 'roomNo', row.parentKey]];
        },
        activeEntity: 'property', nextCursors: { ...(gridConfig.cursors || {}) },
        makeRow(values = {}) {
            const entity = values.entity || 'property';
            const coOwnerIds = Array.isArray(values.coOwnerIds) ? [...values.coOwnerIds] : [];
            const suffix = String(values.key || '').match(/^new-.*?(\d+)$/);
            if (suffix) this.nextKey = Math.max(this.nextKey, Number(suffix[1]) + 1);
            return {
                ...Object.fromEntries((hierarchyFields[entity] || []).map(field => [field, ''])),
                key: hierarchical ? `new-${entity}-${this.nextKey++}` : 'new-' + this.nextKey++,
                entity, isNew: false, changed: false, removed: false,
                uploadNames: {}, existingFiles: {}, waterHasMeter: '0',
                waterMeterNumber: '', waterOpeningReading: '', waterOpeningDate: '', ...values,
                ownerIdSelection: [values.ownerId || ''], propertyTypeSelection: values.propertyType ? [values.propertyType] : [], stateSelection: values.state ? [values.state] : [],
                coOwnerIds, coOwnerSelections: coOwnerIds.map(id => id ? [id] : []),
                activeOwnerIndex: Math.max(0, Math.min(Number(values.activeOwnerIndex) || 0, coOwnerIds.length)),
                waterHasMeterSelection: [String(values.waterHasMeter ?? '0')],
                parentKeySelection: values.parentKey ? [values.parentKey] : [], selectedUploads: {}, previewFiles: {},
            };
        },
        isDraftRow(row) {
            const entity = row?.entity || 'property';
            return !!row && entities.includes(entity) && !!permissions[entity]?.view && (!row.isNew || !!permissions[entity]?.create);
        },
        visibleRows(entity) { return this.rows.filter(row => row.entity === entity); },
        currentRowList() { return this.visibleRows(this.activeEntity); },
        entityCount(entity) {
            const rows = this.visibleRows(entity);
            return rows.length - (rows[rows.length - 1]?.isNew && !this.hasRowData(rows[rows.length - 1]) ? 1 : 0);
        },
        importPropertyData(input) {
            if (permissions.property?.create && permissions.unit?.create) {
                return importBulkExcel(this, input, 'property-data-import', sheets => this.addImportedProperties(sheets), PROPERTY_IMPORT_SHEETS);
            }
        },
        // Reuses properties already in the grid or saved, then adds units that are not there yet.
        async addImportedProperties(sheets) {
            const groups = propertyGroupsFromExcel(sheets, gridConfig.propertyTypes || [], gridConfig.importOwners || []);
            const parents = new Map();
            for (const row of this.visibleRows('property')) {
                const key = propertyImportKey(row.name);
                if (key && !row.removed && !parents.has(key)) parents.set(key, row.key);
            }
            const unresolved = groups.map(group => propertyImportKey(group.name)).filter(key => !parents.has(key));
            const saved = Object.entries(await this.importMatches(unresolved));
            await this.loadRecords(saved.map(([, id]) => id));
            for (const [key, id] of saved) if (this.rows.some(row => row.key === id && !row.removed)) parents.set(key, id);

            const units = groups.flatMap(group => group.units.map(unit => ({ ...unit, propertyName: group.name })));
            const { records: newUnits, skipped } = await this.filterImportRecords(units, unit => unitImportKey(unit.propertyName, unit.unitNo),
                row => row.entity === 'unit' ? [unitImportKey(this.parentRow(row)?.name, row.unitNo)] : []);
            const newProperties = groups.filter(group => !parents.has(propertyImportKey(group.name)));
            this.assertImportCapacity(newProperties.length + newUnits.length, PROPERTY_SAVE_LIMIT, 'records');

            const propertyRows = newProperties.map(group => {
                const key = 'new-property-' + this.nextKey++;
                parents.set(propertyImportKey(group.name), key);
                return { key, entity: 'property', name: group.name, propertyType: group.propertyType };
            });
            const unitRows = newUnits.map(({ propertyName, ...unit }) => ({ ...unit, key: 'new-unit-' + this.nextKey++, entity: 'unit', parentKey: parents.get(propertyImportKey(propertyName)) }));
            if (propertyRows.length || unitRows.length) this.appendImportedRows([...propertyRows, ...unitRows]);
            const reused = groups.length - newProperties.length;
            this.importSummary(propertyRows.length + ' propert' + (propertyRows.length === 1 ? 'y' : 'ies') + ' and ' + unitRows.length + ' unit' + (unitRows.length === 1 ? '' : 's'), skipped);
            if (reused) this.importMessage += ' ' + reused + ' existing propert' + (reused === 1 ? 'y was' : 'ies were') + ' reused for new units.';
        },
        async loadRecords(ids) {
            const missing = ids.filter(id => !this.rows.some(row => row.key === id));
            for (let start = 0; start < missing.length; start += 50) {
                const data = await this.fetchRows({ ids: missing.slice(start, start + 50) });
                this.appendRows(data.rows);
            }
        },
        entityHasErrors(entity) {
            return this.visibleRows(entity).some(row => !this.ancestorRemoved(row) && this.rowErrors(row).length);
        },
        firstValidationError() {
            for (const entity of entities) {
                for (const row of this.visibleRows(entity)) {
                    if (this.ancestorRemoved(row)) continue;
                    const errors = this.rowErrors(row);
                    const error = hierarchyFields[entity].map(field => errors.find(error => this.errorCellField(error.field) === field)).find(Boolean) || errors[0];
                    if (error) return { row, error };
                }
            }
            return null;
        },
        applyServerErrors(errors) {
            base.applyServerErrors.call(this, errors);
            const first = this.firstValidationError();
            if (first) this.focusRowError(first.row, first.error);
        },
        showInvalidField(event) {
            if (!this.validatingRows) return base.showInvalidField.call(this, event);
            const key = event.target.closest('[data-bulk-row-body]')?.dataset.bulkRowBody;
            const row = this.rows.find(row => row.key === key);
            const field = event.target.closest('[data-error-field]')?.dataset.errorField;
            if (row && field && !row.removed && !this.ancestorRemoved(row)) this.setFieldError(row, field, event.target.validationMessage);
        },
        switchEntity(entity) {
            this.nextCursors[this.activeEntity] = this.nextCursor;
            this.activeEntity = entity;
            this.nextCursor = this.nextCursors[entity] || null;
            this.ensureEmptyRow();
            this.$nextTick(() => { if (this.$refs?.gridViewport) this.$refs.gridViewport.scrollTop = 0; this.updateErrorVisibility(); });
        },
        async fetchRows(parameters) {
            const entity = parameters.ids ? 'all' : this.activeEntity;
            const query = new URLSearchParams({ entity });
            if (parameters.after) query.set('after', parameters.after);
            for (const id of parameters.ids || []) query.append('ids[]', id);
            const response = await fetch(gridConfig.rowsUrl + '?' + query.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok) throw new Error('Records unavailable');
            const data = await response.json();
            if (!Array.isArray(data.rows)) throw new Error('Records unavailable');
            data.rows = [...data.rows, ...(data.parents || [])].filter((row, index, all) => all.findIndex(candidate => candidate.key === row.key) === index);
            return data;
        },
        ensureEmptyRow() {
            const focused = document.activeElement;
            const editedKey = focused?.closest('[data-bulk-row-body]')?.dataset.bulkRowBody;
            let added = false;
            for (const entity of entities) {
                if (!permissions[entity]?.create) continue;
                const rows = this.visibleRows(entity);
                const last = rows[rows.length - 1];
                if (!last || !last.isNew || this.hasRowData(last)) { this.rows.push(this.makeRow({ entity, isNew: true })); added = true; }
            }
            if (added && editedKey) this.$nextTick(() => requestAnimationFrame(() => {
                if (document.activeElement === focused) focused.scrollIntoView({ block: 'center', inline: 'nearest' });
            }));
        },
        isEntryRow(row) {
            if (!row.isNew) return false;
            // Entry rows sit at the end of the list, so search backwards instead of filtering every row.
            for (let index = this.rows.length - 1; index >= 0; index--) if (this.rows[index].entity === row.entity) return this.rows[index] === row;
            return false;
        },
        revealNewRow(row) {
            if (!this.isEntryRow(row) || !this.$refs?.gridViewport) return;
            this.$refs.gridViewport.scrollTop = this.$refs.gridViewport.scrollHeight;
        },
        parentRow(row) {
            const parent = row.parentKey ? this.rowByKey(row.parentKey) : undefined;
            return parent?.entity === (row.entity === 'unit' ? 'property' : 'unit') ? parent : undefined;
        },
        ancestorRemoved(row) {
            const parent = this.parentRow(row);
            return !!parent?.removed || (row.entity === 'room' && !!this.parentRow(parent || {})?.removed);
        },
        parentOptions(row, entity) {
            return this.rows.filter(parent => parent.entity === entity && !parent.removed && !this.ancestorRemoved(parent) && (!parent.isNew || this.hasRowData(parent)))
                .map(parent => ({ value: parent.key, label: entity === 'property' ? (parent.name || 'Unnamed property') : `${this.parentRow(parent)?.name || 'Property'} > ${parent.unitNo || 'Unnamed unit'}` }));
        },
        canRemove(row) { return !!permissions[row.entity]?.delete; },
        isPendingRow(row) { return !this.ancestorRemoved(row) && (row.isNew ? this.hasRowData(row) : row.changed || row.removed); },
        counts() {
            const rows = this.submissionRows();
            return { created: rows.filter(row => row.action === 'create').length, updated: rows.filter(row => row.action === 'update').length, removed: rows.filter(row => row.action === 'remove').length };
        },
        isCellDisabled(row, field) { return (waterFields.includes(field) && (!gridConfig.canManageWaterMeters || row.waterSetupLocked || (field !== 'waterHasMeter' && String(row.waterHasMeter) !== '1'))) || row.removed || this.ancestorRemoved(row) || !(permissions[row.entity]?.[row.isNew ? 'create' : 'edit']) || (field === 'parentKey' && !row.isNew); },
        hasRowData(row) { return String(row.waterHasMeter) === '1' || row.coOwnerIds?.some(Boolean) || (hierarchyFields[row.entity] || []).some(field => String(row[field] ?? '').trim()); },
        isFieldRequired(row, field) { return !row.removed && (row.isNew ? this.hasRowData(row) : row.changed) && hierarchyRequired[row.entity].includes(field); },
        addCoOwner(row) {
            const empty = row.coOwnerIds.indexOf('');
            if (empty >= 0) {
                row.activeOwnerIndex = empty + 1;
            } else if (row.coOwnerIds.length < 20) {
                row.coOwnerIds.push('');
                row.coOwnerSelections.push([]);
                row.activeOwnerIndex = row.coOwnerIds.length;
            }
        },
        setCoOwner(row, index, id) {
            if (row.coOwnerIds[index] === id) return;
            row.coOwnerIds[index] = id;
            this.markChanged(row, 'ownerId');
        },
        removeCoOwner(row) {
            const index = row.activeOwnerIndex - 1;
            row.activeOwnerIndex = 0;
            row.coOwnerIds.splice(index, 1);
            row.coOwnerSelections.splice(index, 1);
            this.markChanged(row, 'ownerId');
        },
        errorCellField(field) {
            return /^coOwnerIds(?:\.|$)/.test(field) ? 'ownerId' : base.errorCellField.call(this, field);
        },
        markChanged(row, field = null) {
            if (field) this.clearCellErrors(row, field);
            if (field === 'ownerId' && row.importedOwnerNotes?.length) row.importedOwnerNotes = [];
            row.changed = true; this.draftStored = false;
            this.$nextTick(() => {
                if (field === 'postcode') row.postcode = String(row.postcode || '').replace(/\D/g, '').slice(0, 5);
                this.ensureEmptyRow(); this.persistDraft();
            });
        },
        remove(row) {
            if (row.isNew) {
                const removed = new Set([row.key]);
                for (let level = 0; level < 2; level++) for (const candidate of this.rows) if (candidate.isNew && removed.has(candidate.parentKey)) removed.add(candidate.key);
                this.rows = this.rows.filter(candidate => !removed.has(candidate.key));
            } else if (this.canRemove(row)) row.removed = !row.removed;
            this.ensureEmptyRow(); this.persistDraft();
        },
        submissionRows() {
            const positions = {};
            return this.rows.flatMap(row => {
                const position = positions[row.entity] = (positions[row.entity] ?? -1) + 1;
                if (this.ancestorRemoved(row) || (row.isNew ? !this.hasRowData(row) : !row.changed && !row.removed)) return [];
                const action = row.isNew ? 'create' : (row.removed ? 'remove' : 'update');
                const payload = { action, entity: row.entity, clientKey: row.key, id: row.isNew ? null : row.key, version: row.version || null, rowNumber: position + firstRow };
                if (action !== 'remove') for (const field of hierarchyFields[row.entity]) payload[field] = row[field];
                if (action !== 'remove' && row.entity !== 'room') payload.coOwnerIds = row.coOwnerIds.filter(Boolean);
                if (action !== 'remove' && gridConfig.canManageWaterMeters && !row.waterSetupLocked) for (const field of waterFields) payload[field] = row[field] ?? '';
                if (action === 'remove' && row.entity !== 'property') payload.parentKey = row.parentKey;
                return [payload];
            });
        },
        focusRowError(row, error) {
            this.switchEntity(row.entity);
            const field = this.errorCellField(error.field);
            if (field === 'ownerId') {
                const index = error.field.match(/^coOwnerIds\.(\d+)$/)?.[1];
                const selected = row.coOwnerIds.map((id, position) => id ? position + 1 : 0).filter(Boolean);
                row.activeOwnerIndex = index === undefined ? 0 : (selected[Number(index)] ?? 0);
            }
            const target = [...hierarchyFields[row.entity], ...waterFields].includes(field) ? error : { ...error, field: hierarchyFields[row.entity][0] };
            base.focusRowError.call(this, row, target);
        },
        validateBeforeSave(form) {
            this.fieldErrors = {};
            const submitted = this.submissionRows();
            if (submitted.length > PROPERTY_SAVE_LIMIT) { this.setFieldError(this.rows.find(row => this.hasRowData(row)), 'name', 'Save up to 1,000 changed records at a time.'); }
            for (const row of this.rows) {
                if (row.removed || this.ancestorRemoved(row) || (row.isNew ? !this.hasRowData(row) : !row.changed)) continue;
                if (String(row.waterHasMeter) === '1' && ((row.waterOpeningReading !== '' && row.waterOpeningReading != null) !== !!row.waterOpeningDate)) this.setFieldError(row, row.waterOpeningDate ? 'waterOpeningReading' : 'waterOpeningDate', 'Enter both the opening reading and its date, or leave both blank.');
                for (const field of hierarchyRequired[row.entity]) if (!String(row[field] ?? '').trim()) this.setFieldError(row, field, 'This field is required.');
                if (row.entity !== 'room' && row.postcode && !/^\d{5}$/.test(row.postcode)) this.setFieldError(row, 'postcode', 'Enter a five-digit postcode.');
                if (row.entity !== 'property' && !this.parentRow(row)) this.setFieldError(row, 'parentKey', 'Choose an available parent record.');
                if (row.entity === 'unit' && !row.ownerId && !this.parentRow(row)?.ownerId) this.setFieldError(row, 'ownerId', 'Choose an owner because this property has no owner.');
                if (row.entity !== 'room') {
                    const primary = row.ownerId || (row.entity === 'unit' ? this.parentRow(row)?.ownerId : '');
                    const coOwners = row.coOwnerIds.filter(Boolean);
                    if (coOwners.length && (!primary || coOwners.includes(primary) || new Set(coOwners).size !== coOwners.length)) {
                        this.setFieldError(row, 'ownerId', 'Choose a primary owner and select different people as co-owners.');
                    }
                }
                if (row.entity === 'unit' && row.floor !== '' && row.floor != null && row.floor !== 'G'
                    && (!/^[+-]?\d+$/.test(String(row.floor)) || Number(row.floor) < -2147483648 || Number(row.floor) > 2147483647)) {
                    this.setFieldError(row, 'floor', 'Enter G (Ground Floor) or a whole floor number.');
                }
            }
            let nativeValid;
            this.validatingRows = true;
            try { nativeValid = form.checkValidity(); } finally { this.validatingRows = false; }
            const first = this.firstValidationError();
            if (first) { this.focusRowError(first.row, first.error); return false; }
            return nativeValid;
        },
    };
}
