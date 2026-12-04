async function readBulkExcelFile(file, sheets) {
    if (!/\.xlsx$/i.test(file.name)) throw new Error('Choose an Excel .xlsx file.');
    if (file.size > 5 * 1024 * 1024) throw new Error('Choose an Excel file no larger than 5 MB.');
    try {
        const { readSheet } = await import('read-excel-file/browser');
        if (sheets) return await Promise.all(sheets.map(sheet => readSheet(file, sheet)));
        return await readSheet(file);
    } catch {
        throw new Error(sheets ? 'Choose an .xlsx workbook with the ' + sheets.join(' and ') + ' worksheets.' : 'This Excel file could not be read. Save it as .xlsx and try again.');
    }
}

export async function importBulkExcel(editor, input, modalId, addRows, sheets = null) {
    if (editor.importingExcel || editor.saving || editor.operationKey || editor.progressStopped || editor.loadingRows || editor.restoringDraft) return;
    const file = input.files?.[0];
    if (!file) {
        input.setCustomValidity('Choose an Excel .xlsx file.');
        input.reportValidity();
        return;
    }
    editor.importingExcel = true;
    input.setCustomValidity('');
    try {
        const rows = await readBulkExcelFile(file, sheets);
        if (editor.progressStopped || editor.discarding) return;
        await addRows(rows);
        input.value = '';
        editor.$dispatch('close-' + modalId);
    } catch (error) {
        if (editor.progressStopped) return;
        input.setCustomValidity(error.message);
        editor.$nextTick(() => input.reportValidity());
    } finally {
        editor.importingExcel = false;
    }
}
