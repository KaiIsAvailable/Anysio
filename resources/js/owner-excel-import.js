export const OWNER_IMPORT_LIMIT = 1000;

const ownerHeaders = [
    ['name', 'fullname'],
    ['identificationno'],
    ['contactno'],
    ['anothercontact'],
    ['name', 'contactname'],
    ['email'],
];

export function ownersFromExcelRows(rows, available = OWNER_IMPORT_LIMIT) {
    const headerIndex = rows.slice(0, 20).findIndex(row => ownerHeaders.every((aliases, column) =>
        aliases.includes(String(row[column] ?? '').toLowerCase().replace(/[^a-z]/g, ''))));
    if (headerIndex < 0) {
        throw new Error('Use this column order on the first worksheet: Name, Identification No, Contact No., Another Contact, Name, E-mail.');
    }

    const owners = [];
    for (let index = headerIndex + 1; index < rows.length; index++) {
        const [fullName, identification, primary, additional, contactName, loginEmail] = rows[index];
        if ([fullName, identification, primary, additional, contactName, loginEmail].every(value => String(value ?? '').trim() === '')) continue;
        const excelRow = index + 1;
        const name = excelText(fullName, 'owner name', excelRow);
        if (!name) throw new Error('Enter the owner name in Excel row ' + excelRow + '.');
        const phone = excelDigits(primary, 'primary phone number', excelRow);
        const additionalPhone = excelDigits(additional, 'additional phone number', excelRow);
        const additionalName = excelText(contactName, 'additional contact name', excelRow);
        if (additionalName && !additionalPhone) {
            throw new Error('Enter the additional phone number for the contact name in Excel row ' + excelRow + '.');
        }
        const importPhoneReview = [];
        if (typeof primary === 'number') importPhoneReview.push(0);
        if (typeof additional === 'number') importPhoneReview.push(1);

        owners.push({
            name,
            ic: excelDigits(identification, 'IC number', excelRow),
            phone,
            email: excelText(loginEmail, 'email address', excelRow),
            additionalPhones: additionalPhone ? [additionalPhone] : [],
            additionalPhoneDetails: additionalPhone ? [{ name: additionalName, relationship: '' }] : [],
            importedExcelRow: excelRow,
            importPhoneReview,
        });
        if (owners.length > available) {
            throw new Error('Up to 1,000 changed owners can be saved together. Reduce the file or save your current changes first.');
        }
    }
    if (!owners.length) throw new Error('No owner records were found below the column headings.');
    return owners;
}

function excelText(value, label, row) {
    if (value == null) return '';
    if (typeof value !== 'string' || value.trim().length > 255) {
        throw new Error('Check the ' + label + ' in Excel row ' + row + '. Use text up to 255 characters.');
    }
    return value.trim();
}

function excelDigits(value, label, row) {
    if (value == null || (typeof value === 'string' && value.trim() === '')) return '';
    if (typeof value === 'string' || (typeof value === 'number' && Number.isSafeInteger(value) && value >= 0)) {
        const digits = String(value).replace(/[\s()-]/g, '');
        if (/^\d{1,20}$/.test(digits)) return digits;
    }
    throw new Error('Check the ' + label + ' in Excel row ' + row + '. Use a single number with up to 20 digits.');
}
