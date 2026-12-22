/**
 * Gives every kind of piece in one profile a letter and a colour, longest first.
 *
 * Two pieces are the same kind when name and length match. Colours are handed out in order, so
 * they only repeat after eight kinds; the letter never repeats, so the drawing also works in
 * black and white and for colour-blind readers.
 */
export const pieceKey = (label, length) => `${label}|${length}`;

/** 0 → A, 25 → Z, 26 → AA */
const letter = (i) => (i >= 26 ? letter(Math.floor(i / 26) - 1) : '') + String.fromCharCode(65 + (i % 26));

export function pieceKinds(profile) {
    const kinds = new Map();
    for (const cut of profile.bars.flatMap((bar) => bar.cuts)) {
        const key = pieceKey(cut.label, cut.length);
        if (!kinds.has(key)) kinds.set(key, { key, label: cut.label, length: cut.length, count: 0 });
        kinds.get(key).count++;
    }

    return [...kinds.values()]
        .sort((a, b) => b.length - a.length)
        .map((kind, i) => ({ ...kind, mark: letter(i), style: { background: `var(--cut-${(i % 8) + 1})`, color: `var(--on-cut-${(i % 8) + 1})` } }));
}
