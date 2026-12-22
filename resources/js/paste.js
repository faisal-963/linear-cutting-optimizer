/**
 * Reads rows copied from Excel or Google Sheets. A spreadsheet puts tabs between cells and line breaks between rows.
 *
 * In each row the first number is the length and the next one the quantity (1 if there is none).
 * Of the texts before them, two are "profile, name" and one is just the name. Rows without a number,
 * such as a heading, are skipped. Returns [] for ordinary text, which should be pasted as usual.
 */
export function rowsFromClipboard(text, defaultProfile = '') {
    if (!text.includes('\t')) return [];

    return text.split(/\r?\n/).flatMap((line) => {
        const cells = line.split('\t').map((cell) => cell.trim());
        const at = cells.findIndex((cell, i) => toNumber(cell) !== null && !cells.slice(i + 1).some((next) => next && toNumber(next) === null));
        if (at === -1) return [];
        const texts = cells.slice(0, at).filter(Boolean);
        const [length, quantity] = cells.slice(at).filter(Boolean).map(toNumber);
        return [{ profile: texts.length > 1 ? texts[0] : defaultProfile, label: texts.at(-1) ?? '', length, quantity: quantity ?? 1 }];
    });
}

/** "1,250" and "١٢٥٠" → 1250; null for anything that is not a number. */
function toNumber(cell) {
    const western = cell.replace(/[٠-٩]/g, (digit) => '٠١٢٣٤٥٦٧٨٩'.indexOf(digit)).replace(/[,٬\s]/g, '');
    return /^\d+(\.\d+)?$/.test(western) ? Math.round(Number(western)) : null;
}
