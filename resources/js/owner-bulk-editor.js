import { createBulkEditor } from './bulk-editor';

const fields = ['name', 'email', 'phone', 'ic', 'gender', 'address', 'postcode', 'city', 'state',
    'companyName', 'ssmOld', 'ssmNew', 'companyPhone', 'companyEmail', 'companyAddress',
    'bankName', 'bankCode', 'accountHolder', 'accountNumber'];
const companyFields = ['companyName', 'ssmOld', 'ssmNew', 'companyPhone', 'companyEmail', 'companyAddress'];
const bankFields = ['bankName', 'bankCode', 'accountHolder', 'accountNumber'];

export function ownerBulkEditor(initialRows, canCreate = true, draftKey = null, saved = false, firstRow = 1, initialOperation = null, progressConfig = {}, serverErrors = {}, gridConfig = {}) {
    const base = createBulkEditor(initialRows, canCreate, draftKey, saved, firstRow, initialOperation, progressConfig, serverErrors, { modalPrefix: 'owner-bulk', recordSingular: 'owner', ...gridConfig });
    return {
        ...base,
        makeRow(values = {}) {
            const additionalPhones = Array.isArray(values.additionalPhones) ? [...values.additionalPhones] : [];
            return { ...Object.fromEntries(fields.map(field => [field, ''])),
                key: 'new-' + this.nextKey++, isNew: false, changed: false, removed: false,
                accountLastFour: '', accountNumberPending: false, uploadNames: {}, existingFiles: {}, additionalPhonesChanged: false,
                ...values, genderSelection: values.gender ? [values.gender] : [], stateSelection: values.state ? [values.state] : [], selectedUploads: {}, previewFiles: {},
                additionalPhones, activeContactIndex: Math.max(0, Math.min(Number(values.activeContactIndex) || 0, additionalPhones.length)),
            };
        },
        isCellDisabled(row) { return row.removed; },
        contactList(row) {
            return row ? [row.phone, ...row.additionalPhones].map(phone => ({ phone })) : [];
        },
        activePhone(row) {
            return row.activeContactIndex ? row.additionalPhones[row.activeContactIndex - 1] : row.phone;
        },
        addPhone(row) {
            const blank = row.additionalPhones.findIndex(phone => !phone);
            if (blank >= 0) {
                this.selectContact(row, blank + 1);
            } else if (row.additionalPhones.length < 20) {
                row.additionalPhones.push('');
                this.selectContact(row, row.additionalPhones.length);
            }
            this.focusContactInput(row);
        },
        setActivePhone(row, input) {
            const phone = input.value.replace(/\D/g, '').slice(0, 20);
            input.value = phone;
            if (row.activeContactIndex) {
                row.additionalPhones[row.activeContactIndex - 1] = phone;
                row.additionalPhonesChanged = true;
            } else {
                row.phone = phone;
            }
            this.markChanged(row, 'phone');
        },
        errorCellField(field) {
            return /^additionalPhones(?:\.|$)/.test(field) ? 'phone' : base.errorCellField(field);
        },
        focusRowError(row, error) {
            const match = error.field.match(/^additionalPhones\.(\d+)$/);
            if (match) this.selectContact(row, Number(match[1]) + 1);
            else if (error.field === 'phone') this.selectContact(row, 0);
            base.focusRowError.call(this, row, error);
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
                if (row.additionalPhonesChanged) payload.additionalPhones = [...row.additionalPhones];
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
