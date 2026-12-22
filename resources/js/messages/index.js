import kit from '../kit/messages.js';
import ar from './ar.js';
import en from './en.js';

// The kit's hint speaks of pages and customers; this app has materials and actions.
export const messages = {
    en: { ...en, kit: { ...kit.en, ...en.kit } },
    ar: { ...ar, kit: { ...kit.ar, ...ar.kit } },
};
