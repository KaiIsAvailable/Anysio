import { importText } from './bulk-import-keys';

export const PROPERTY_IMPORT_SHEETS = ['Property Info', 'Unit Info'];
const PROPERTY_HEADINGS = ['Property Name', 'Type'];
const UNIT_HEADINGS = ['Unit Number', 'Name', 'Second Owner', 'Third Owner', 'Block', 'Floor', 'Sqft', 'Mailing Address', 'Postcode', 'City', 'State'];
const text = value => String(value ?? '').trim();

function sheetRecords(rows, headings, sheet) {
    const key = value => importText(value).replace(/[^a-z0-9]/g, '');
    const header = rows.slice(0, 20).findIndex(row => headings.every(heading => row.some(cell => key(cell) === key(heading))));
    if (header < 0) throw new Error('Check the column headings in ' + sheet + '. Expected ' + headings.join(', ') + '.');
    const positions = headings.map(heading => rows[header].findIndex(cell => key(cell) === key(heading)));
    return rows.slice(header + 1).flatMap((row, index) => {
        const values = positions.map(position => text(row[position]));
        return values.some(Boolean) ? [{ values, line: header + index + 2 }] : [];
    });
}

// Owners match by exact name (ignoring case and spacing). Names shared by several owners are left for the user to choose.
function ownerResolver(owners) {
    const matches = new Map();
    for (const { id, name } of owners) {
        const key = importText(name);
        if (key) matches.set(key, [...(matches.get(key) ?? []), id]);
    }
    return name => {
        const found = matches.get(importText(name)) ?? [];
        return found.length === 1 ? { id: found[0], note: '' } : { id: '', note: name + (found.length ? ' (multiple matches)' : ' (no match)') };
    };
}

// Unit Info blocks such as "15A" belong to Property Info names such as "A15".
function propertyForBlock(groups, block) {
    const parts = block.match(/^(\d+)\s*([a-z]+)$/i);
    return groups.get(importText(block)) ?? (parts ? groups.get(importText(parts[2] + parts[1])) : undefined);
}

export function propertyGroupsFromExcel([properties, units], propertyTypes, owners) {
    const groups = new Map();
    for (const { values: [name, type], line } of sheetRecords(properties, PROPERTY_HEADINGS, 'Property Info')) {
        const propertyType = propertyTypes.find(option => importText(option) === importText(type));
        if (!name || name.length > 255 || !propertyType || groups.has(importText(name))) {
            throw new Error('Check the property name and type in Property Info row ' + line + '. Use a unique property name and a valid type.');
        }
        groups.set(importText(name), { name, propertyType, units: [] });
    }
    if (!groups.size || groups.size > 100) throw new Error('Property Info must contain 1 to 100 properties.');

    const resolveOwner = ownerResolver(owners);
    for (const { values, line } of sheetRecords(units, UNIT_HEADINGS, 'Unit Info')) {
        const [unitNo, primary, second, third, block, floor, sqft, address, postcode, city, state] = values;
        const group = propertyForBlock(groups, block);
        if (!group) throw new Error('No property in Property Info matches the block in Unit Info row ' + line + '.');
        if (!unitNo || unitNo.length > 255) throw new Error('Enter a unit number up to 255 characters in Unit Info row ' + line + '.');
        const owned = [primary, ...[second, third].filter(Boolean)].map(name => name ? resolveOwner(name) : { id: '', note: '' });
        group.units.push({
            unitNo, block, floor: floor.toUpperCase(), sqft, address, city, state,
            postcode: /^\d{1,4}$/.test(postcode) ? postcode.padStart(5, '0') : postcode,
            ownerId: owned[0].id, coOwnerIds: owned.slice(1).map(owner => owner.id),
            importedOwnerNotes: owned.map(owner => owner.note).filter(Boolean), importedExcelRow: line,
        });
    }
    return [...groups.values()];
}
