export const propertyImportKey = value => String(value ?? '').trim().toLowerCase();
const ownerNameKey = value => propertyImportKey(value).replace(/\s+/g, ' ');
const text = value => String(value ?? '').trim();

function sheetRecords(rows, headings, sheet) {
    const key = value => propertyImportKey(value).replace(/[^a-z0-9]/g, '');
    const header = rows.slice(0, 20).findIndex(row => headings.every(heading => row.some(cell => key(cell) === key(heading))));
    if (header < 0) throw new Error('Check the column headings in ' + sheet + '. Expected ' + headings.join(', ') + '.');
    const positions = headings.map(heading => rows[header].findIndex(cell => key(cell) === key(heading)));
    return rows.slice(header + 1).flatMap((row, index) => {
        const values = positions.map(position => text(row[position]));
        return values.some(Boolean) ? [{ values, line: header + index + 2 }] : [];
    });
}

export function propertyGroupsFromExcel([properties, units], propertyTypes, owners) {
    const groups = new Map();
    const ownerMatches = new Map();
    for (const { id, name } of owners) {
        const key = ownerNameKey(name);
        if (!key) continue;
        const matches = ownerMatches.get(key) ?? new Set();
        matches.add(id);
        ownerMatches.set(key, matches);
    }

    for (const { values: [name, type], line } of sheetRecords(properties, ['Property Name', 'Type'], 'Property Info')) {
        const key = propertyImportKey(name);
        const propertyType = propertyTypes.find(option => propertyImportKey(option) === propertyImportKey(type));
        if (!name || name.length > 255 || !propertyType || groups.has(key)) {
            throw new Error('Check the property name and type in Property Info row ' + line + '. Use a unique property name and a valid type.');
        }
        groups.set(key, { name, propertyType, units: [] });
    }
    if (!groups.size || groups.size > 100) throw new Error('Property Info must contain 1 to 100 properties.');

    const seen = new Set();
    const headers = ['Unit Number', 'Name', 'Second Owner', 'Third Owner', 'Block', 'Floor', 'Sqft', 'Mailing Address', 'Postcode', 'City', 'State'];
    for (const { values, line } of sheetRecords(units, headers, 'Unit Info')) {
        const [unitNo, primary, second, third, block, floor, sqft, address, postcode, city, state] = values;
        const blockMatch = block.match(/^(\d+)\s*([a-z]+)$/i);
        const group = groups.get(propertyImportKey(block)) ?? (blockMatch && groups.get(propertyImportKey(blockMatch[2] + blockMatch[1])));
        if (!group) throw new Error('No property matches the block in Unit Info row ' + line + '.');
        const key = propertyImportKey(group.name) + '|' + propertyImportKey(unitNo);
        if (!unitNo || unitNo.length > 255 || seen.has(key)) throw new Error('Check the missing or repeated unit number in Unit Info row ' + line + '.');
        seen.add(key);
        const ownerNames = [primary, ...[second, third].filter(Boolean)];
        const notes = ownerNames.map(name => {
            if (!name) return '';
            const matches = ownerMatches.get(ownerNameKey(name));
            return matches?.size === 1 ? '' : name + (matches?.size ? ' (multiple matches)' : ' (no match)');
        });
        const ownerIds = ownerNames.map(name => {
            const matches = ownerMatches.get(ownerNameKey(name));
            return matches?.size === 1 ? [...matches][0] : '';
        });
        group.units.push({
            unitNo, block, floor: floor.toUpperCase(), sqft, address, postcode: /^\d{1,4}$/.test(postcode) ? postcode.padStart(5, '0') : postcode,
            city, state, ownerId: ownerIds[0], coOwnerIds: ownerIds.slice(1), importedOwnerNotes: notes, importedExcelRow: line,
        });
    }
    return [...groups.values()];
}
