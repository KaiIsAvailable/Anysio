import { createBulkEditor } from './bulk-editor';
import { importBulkExcel } from './bulk-excel-file';
import { ownersFromExcelRows, OWNER_IMPORT_LIMIT } from './owner-excel-import';
import { ownerImportKey, ownerRowKeys } from './bulk-import-keys';

const fields = ['name', 'email', 'phone', 'ic', 'gender', 'address', 'postcode', 'city', 'state',
    'companyName', 'ssmOld', 'ssmNew', 'companyPhone', 'companyEmail', 'companyAddress',
    'bankName', 'bankCode', 'accountHolder', 'accountNumber'];
const companyFields = ['companyName', 'ssmOld', 'ssmNew', 'companyPhone', 'companyEmail', 'companyAddress'];
const bankFields = ['bankName', 'bankCode', 'accountHolder', 'accountNumber'];

export function ownerBulkEditor(initialRows, canCreate = true, draftKey = null, saved = false, firstRow = 1, initialOperation = null, progressConfig = {}, serverErrors = {}, gridConfig = {}) {
    const base = createBulkEditor(initialRows, canCreate, draftKey, saved, firstRow, initialOperation, progressConfig, serverErrors, { modalPrefix: 'owner-bulk', recordSingular: 'owner', ...gridConfig });
    return {
        ...base,
        phoneDetailsRowKey: null,
        importOwnerData(input) {
            if (canCreate) return importBulkExcel(this, input, 'owner-data-import', rows => this.addImportedOwners(rows));
        },
        async addImportedOwners(records) {
            if (!canCreate) return;
            const { records: owners, skipped } = await this.filterImportRecords(ownersFromExcelRows(records, Infinity), ownerImportKey, ownerRowKeys);
            this.assertImportCapacity(owners.length, OWNER_IMPORT_LIMIT, 'owners');
            if (owners.length) {
                const first = this.appendImportedRows(owners.map(owner => ({ ...owner, additionalPhonesChanged: owner.additionalPhones.length > 0 })));
                this.$nextTick(() => this.errorBody(first)?.scrollIntoView({ block: 'center', inline: 'nearest' }));
            }
            this.importSummary(owners.length + ' owner' + (owners.length === 1 ? '' : 's'), skipped);
        },
        makeRow(values = {}) {
            const additionalPhones = Array.isArray(values.additionalPhones) ? [...values.additionalPhones] : [];
            return { ...Object.fromEntries(fields.map(field => [field, ''])),
                key: 'new-' + this.nextKey++, isNew: false, changed: false, removed: false,
                accountLastFour: '', accountNumberPending: false, uploadNames: {}, existingFiles: {}, additionalPhonesChanged: false,
                ...values, genderSelection: values.gender ? [values.gender] : [], stateSelection: values.state ? [values.state] : [], selectedUploads: {}, previewFiles: {},
                additionalPhoneDetails: additionalPhones.map((phone, index) => ({ name: '', relationship: '', ...values.additionalPhoneDetails?.[index] })),
                additionalPhones, activeContactIndex: Math.max(0, Math.min(Number(values.activeContactIndex) || 0, additionalPhones.length)),
            };
        },
        isCellDisabled(row) { return row.removed; },
        contactList(row) {
            return row ? [
                { phone: row.phone },
                ...row.additionalPhones.map((phone, index) => ({ phone, ...row.additionalPhoneDetails[index] })),
            ] : [];
        },
        activePhone(row) {
            return row.activeContactIndex ? row.additionalPhones[row.activeContactIndex - 1] : row.phone;
        },
        selectContact(row, index) {
            const previous = row.activeContactIndex;
            base.selectContact.call(this, row, index);
            if (this.phoneDetailsRowKey === row.key && row.activeContactIndex !== previous) {
                this.phoneDetailsRowKey = null;
            }
        },
        addPhone(row) {
            const blank = row.additionalPhones.findIndex(phone => !phone);
            if (blank >= 0) {
                this.selectContact(row, blank + 1);
            } else if (row.additionalPhones.length < 20) {
                row.additionalPhones.push('');
                row.additionalPhoneDetails.push({ name: '', relationship: '' });
                this.selectContact(row, row.additionalPhones.length);
            }
            this.focusContactInput(row);
        },
        setActivePhone(row, input) {
            const phone = input.value.replace(/\D/g, '').slice(0, 20);
            input.value = phone;
            if (row.importPhoneReview?.includes(row.activeContactIndex)) {
                row.importPhoneReview = row.importPhoneReview.filter(index => index !== row.activeContactIndex);
            }
            if (row.activeContactIndex) {
                row.additionalPhones[row.activeContactIndex - 1] = phone;
                row.additionalPhonesChanged = true;
            } else {
                row.phone = phone;
            }
            this.markChanged(row, 'phone');
        },
        activePhoneDetail(row, field) {
            return row.additionalPhoneDetails[row.activeContactIndex - 1]?.[field] ?? '';
        },
        setPhoneDetail(row, field, value) {
            if (!row.activeContactIndex) return;
            row.additionalPhoneDetails[row.activeContactIndex - 1][field] = value;
            row.additionalPhonesChanged = true;
            this.markChanged(row, 'phone');
        },
        togglePhoneDetails(row) {
            this.phoneDetailsRowKey = this.phoneDetailsRowKey === row.key ? null : row.key;
            if (this.phoneDetailsRowKey) {
                this.$nextTick(() => this.errorBody(row)?.querySelector('[data-owner-phone-detail="name"]')?.focus());
            }
        },
        errorCellField(field) {
            return /^(?:additionalPhones|additionalPhoneDetails)(?:\.|$)/.test(field)
                ? 'phone' : base.errorCellField(field);
        },
        focusRowError(row, error) {
            const match = error.field.match(/^additionalPhones\.(\d+)$|^additionalPhoneDetails\.(\d+)\.(name|relationship)$/);
            if (match) this.selectContact(row, Number(match[1] ?? match[2]) + 1);
            else if (error.field === 'phone') this.selectContact(row, 0);
            const detailField = match?.[3];
            if (detailField) this.phoneDetailsRowKey = row.key;
            base.focusRowError.call(this, row, error);
            if (detailField) this.$nextTick(() => this.errorBody(row)?.querySelector(`[data-owner-phone-detail="${detailField}"]`)?.focus());
        },
        duplicateFields(row) {
            const account = row.isNew ? gridConfig.identityScope : row.identityScope;
            return [['name', account], ['email', null, row.userId], ['ic', account], ['phone', account],
                ...row.additionalPhones.map(phone => ['phone', account, row.key, phone])];
        },
        hasRowData(row) {
            return fields.some(field => String(row[field] || '').trim()) || row.additionalPhones.some(Boolean) || Object.values(row.uploadNames).some(Boolean);
        },
        isFieldRequired(row, field) {
            if (row.removed || (row.isNew ? !this.hasRowData(row) : !row.changed)) return false;
            if (field === 'name') return true;
            if (field === 'companyName') return companyFields.some(key => String(row[key] || '').trim()) || Object.values(row.uploadNames).some(Boolean);
            if (['bankName', 'accountHolder', 'accountNumber'].includes(field)) {
                return bankFields.some(key => String(row[key] || '').trim()) && (field !== 'accountNumber' || row.accountNumberPending || !row.accountLastFour);
            }
            return false;
        },
        markChanged(row, field = null) {
            if (field) this.clearCellErrors(row, field);
            row.changed = true;
            this.draftStored = false;
            this.$nextTick(() => {
                if (['phone', 'companyPhone', 'ic', 'postcode', 'accountNumber'].includes(field)) {
                    const length = { phone: 20, companyPhone: 20, ic: 12, postcode: 10, accountNumber: 50 }[field];
                    row[field] = String(row[field] || '').replace(/\D/g, '').slice(0, length);
                }
                this.ensureEmptyRow();
                this.persistDraft();
            });
        },
        submissionRows() {
            return this.rows.flatMap((row, index) => {
                if (row.isNew ? !this.hasRowData(row) : !row.changed && !row.removed) return [];
                const action = row.isNew ? 'create' : (row.removed ? 'remove' : 'update');
                const payload = { action, id: row.isNew ? null : row.key, version: row.version || null, rowNumber: index + firstRow, uploadKey: row.key };
                if (action === 'remove') return [payload];
                for (const field of fields) payload[field] = row[field];
                if (row.additionalPhonesChanged) {
                    payload.additionalPhones = [...row.additionalPhones];
                    payload.additionalPhoneDetails = row.additionalPhones.map((phone, index) => phone
                        ? { ...row.additionalPhoneDetails[index] }
                        : {});
                }
                payload.fileFields = Object.keys(row.uploadNames).filter(field => row.uploadNames[field]);
                return [payload];
            });
        },
        validateBeforeSave(form) {
            this.fieldErrors = {};
            for (const row of this.rows) {
                if (row.removed || (row.isNew ? !this.hasRowData(row) : !row.changed)) continue;
                for (const field of fields) {
                    if (this.isFieldRequired(row, field) && !String(row[field] || '').trim()) this.setFieldError(row, field, 'This field is required.');
                }
            }
            const nativeValid = form.checkValidity();
            const first = this.rows.find(row => this.rowErrors(row).length);
            if (first) {
                this.$nextTick(() => this.focusRowError(first, this.rowErrors(first)[0]));
                return false;
            }
            return nativeValid;
        },
    };
}
