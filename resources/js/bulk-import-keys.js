// Duplicate keys for Excel imports. Keep in sync with App\Services\BulkImportMatcher.
export const importText = value => String(value ?? '').replace(/\s+/g, ' ').trim().toLowerCase();
const importDigits = value => String(value ?? '').replace(/\D/g, '');

// Owners match on IC number. Without an IC, they match on name and primary phone.
export const ownerImportKey = ({ ic, name, phone }) => {
    if (importDigits(ic)) return 'ic:' + importDigits(ic);
    return importText(name) ? 'owner:' + importText(name) + '|' + importDigits(phone) : '';
};
export const ownerRowKeys = row => [
    importDigits(row.ic) ? 'ic:' + importDigits(row.ic) : '',
    importText(row.name) ? 'owner:' + importText(row.name) + '|' + importDigits(row.phone) : '',
].filter(Boolean);

// The tenant import only carries names, so the name is the key.
export const tenantImportKey = ({ name }) => importText(name) ? 'tenant:' + importText(name) : '';

// Properties match on name. Units match on their property name and unit number.
export const propertyImportKey = name => importText(name) ? 'property:' + importText(name) : '';
export const unitImportKey = (propertyName, unitNo) => importText(propertyName) && importText(unitNo)
    ? 'unit:' + importText(propertyName) + '|' + importText(unitNo) : '';
