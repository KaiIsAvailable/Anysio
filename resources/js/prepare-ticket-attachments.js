import { compressPhoto } from './photo-compression.js';

const extensionOf = file => file.name.split('.').pop().toLowerCase();

export function prepareTicketAttachments(existing, incoming, limits) {
    const countError = 'The selection exceeds the file count or total size limit.';
    if (existing.length + incoming.length > limits.max_files) throw new Error(countError);
    const needsCompression = file => ['jpg', 'jpeg', 'png'].includes(extensionOf(file))
        && file.size > limits.types[extensionOf(file)]?.max_kb * 1024;
    const checkTotal = prepared => {
        if ([...existing, ...prepared].reduce((total, file) => total + file.size, 0) > limits.max_total_kb * 1024) {
            throw new Error(countError);
        }
        return prepared;
    };
    for (const file of incoming) {
        const type = limits.types[extensionOf(file)];
        if (!type) throw new Error(file.name + ': unsupported file format.');
        if (!needsCompression(file) && file.size > type.max_kb * 1024) {
            throw new Error(file.name + ': maximum ' + (type.max_kb / 1024) + ' MB per file.');
        }
    }
    if (!incoming.some(needsCompression)) return checkTotal(incoming);
    return (async () => {
        const prepared = [];
        for (const file of incoming) {
            prepared.push(needsCompression(file)
                ? await compressPhoto(file, { maxBytes: limits.types[extensionOf(file)].max_kb * 1024, maxDimension: limits.image_max_dimension || 1920 })
                : file);
        }
        return checkTotal(prepared);
    })();
}
