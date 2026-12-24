import { number, t } from './kit/i18n';

/** 2068 → "2,068 mm" / "2,068 مم" */
export const mm = (value) => t('unit.mm', { n: value });

/** 42500 → "42.5 m", for long sums */
export const metres = (value) => t('unit.m', { n: Math.round(value / 100) / 10 });

/** The isolate characters keep the % sign behind the number inside an Arabic sentence. */
export const percent = (value) => `\u2066${number(value)}%\u2069`;
