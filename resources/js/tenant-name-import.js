export const TENANT_IMPORT_LIMIT = 1000;

export function tenantNamesFromRows(rows, available = TENANT_IMPORT_LIMIT) {
    const headings = new Set(['customername', 'fullname', 'tenantname', 'name']);
    let headerRow = -1;
    let nameColumn = -1;
    for (let index = 0; index < Math.min(rows.length, 20); index++) {
        const matches = rows[index].flatMap((value, column) => typeof value === 'string' && headings.has(value.trim().toLowerCase().replace(/[\s_.-]/g, '')) ? [column] : []);
        if (matches.length > 1) throw new Error('Use one Customer Name or Full Name column.');
        if (matches.length === 1) { headerRow = index; nameColumn = matches[0]; break; }
    }
    if (headerRow < 0) throw new Error('The first worksheet must contain a Customer Name or Full Name column.');
    const names = [];
    for (let index = headerRow + 1; index < rows.length; index++) {
        const value = rows[index][nameColumn];
        if (value === null || value === undefined || (typeof value === 'string' && !value.trim())) continue;
        if (typeof value !== 'string' || value.trim().length > 255) throw new Error('Check the customer name in Excel row ' + (index + 1) + '. Names must be text up to 255 characters.');
        names.push(value.trim());
        if (names.length > available) throw new Error('Up to 1,000 changed tenants can be saved together. Reduce the file or save your current changes first.');
    }
    if (!names.length) throw new Error('No customer names were found below the column heading.');
    return names;
}

