// Statement-style invoice helpers for the shared document preview engine.

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[char]));

const IMAGE_VARIABLES = ['issuer_company_logo', 'user_company_logo', 'tenant_company_logo', 'owner_company_logo'];

export const INVOICE_COLUMNS = ['doc_id', 'description', 'effective_date', 'due_date', 'qty', 'unit_price', 'amount'];

function formatAmount(amount) {
    if (typeof amount !== 'number') return escapeHtml(amount || '0.00');
    return (amount > 100 ? amount / 100 : amount).toFixed(2);
}

function cell(column, item, index, vars) {
    const amount = formatAmount(item.amount);
    const base = 'padding: 10px 15px; vertical-align: top;';
    switch (column) {
        case 'doc_id':
            return `<td style="${base} white-space: nowrap;">${escapeHtml(vars.invoice_no || '')}${String(index + 1).padStart(3, '0')}</td>`;
        case 'description': {
            const name = item.name || item.fee_type?.name || item.description || 'Item';
            const detail = (item.name || item.fee_type?.name) && item.description?.trim()
                ? `<br><small style="color: #4b5563;">${escapeHtml(item.description).replace(/\n/g, '<br>')}</small>` : '';
            return `<td style="${base}">${escapeHtml(name)}${detail}</td>`;
        }
        case 'effective_date':
            return `<td style="${base} white-space: nowrap;">${escapeHtml(vars.invoice_effective_date || '')}</td>`;
        case 'due_date':
            return `<td style="${base} white-space: nowrap;">${escapeHtml(vars.invoice_duedate || '')}</td>`;
        case 'qty':
            return `<td style="${base} text-align: center;">1</td>`;
        case 'unit_price':
        case 'amount':
            return `<td style="${base} text-align: right; white-space: nowrap;">${amount}</td>`;
        default:
            return `<td style="${base}"></td>`;
    }
}

/**
 * Build item rows for a tbody that declares its columns, e.g.
 * <tbody id="dynamic-invoice-tbody" data-columns="doc_id,description,effective_date,due_date,amount">.
 */
export function renderInvoiceColumnRows(items, columnList, vars = {}) {
    const columns = String(columnList || '').split(',').map(c => c.trim()).filter(c => INVOICE_COLUMNS.includes(c));
    if (!columns.length) return null;
    if (!items?.length) {
        return `<tr><td colspan="${columns.length}" style="padding: 12px 15px; text-align: center; color: #94a3b8; font-style: italic;">No items recorded.</td></tr>`;
    }
    return items.map((item, index) => `<tr style="border-bottom: 1px solid #e5e7eb;">${
        columns.map(column => cell(column, item, index, vars)).join('')
    }</tr>`).join('');
}

/** Point logo images marked with data-variable at their URL; drop them when there is none. */
export function applyImageVariables(root, vars = {}) {
    root.querySelectorAll('img[data-variable]').forEach(image => {
        const name = image.getAttribute('data-variable');
        if (!IMAGE_VARIABLES.includes(name)) return;
        const url = String(vars[name] ?? '');
        if (/^(https?:\/\/|\/(?!\/)|data:image\/(png|jpe?g|gif|webp|svg\+xml);)/i.test(url)) image.setAttribute('src', url);
        else image.remove();
    });
}
