import arabic from '../../lang/ar.json';
import { prefs } from './kit/prefs';

/**
 * Keeps the names of the sample jobs and the window helper in one language.
 *
 * A profile name decides which pieces share a bar. If the language changed and only new rows used
 * the new names, "Frame" and "إطار" would be planned as two different profiles. So on a language
 * switch every name we know is renamed everywhere at once: rows, offcuts, samples and the plan.
 * The server translates with the same file (lang/ar.json); names the user typed stay as they are.
 */
const pairs = Object.entries(arabic);
const dictionaries = {
    ar: new Map(pairs.map(([en, ar]) => [en.toLowerCase(), ar])), // profiles are case-insensitive
    en: new Map(pairs.map(([en, ar]) => [ar, en])),
};

function rename(text, isPiece) {
    const known = (name) => dictionaries[prefs.locale].get(name.trim().toLowerCase());
    if (known(text)) return known(text);

    // The window helper puts a reference in front of a piece name: "W2 Frame horizontal".
    const [, reference, name] = (isPiece && text.match(/^(.*?\d) (\D.*)$/)) || [];
    return name && known(name) ? `${reference} ${known(name)}` : text;
}

/** A copy of any data from the API or the form, with every known profile and piece name in the current language. */
export const localize = (data) =>
    JSON.parse(JSON.stringify(data), (key, value) => (typeof value === 'string' && ['profile', 'label'].includes(key) ? rename(value, key === 'label') : value));
