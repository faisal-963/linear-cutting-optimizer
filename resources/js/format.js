import { number, t } from './kit/i18n';

/** 2068 → "2,068 mm" / "2,068 مم" */
export const mm = (value) => t('unit.mm', { n: value });

/** The isolate characters keep the % sign behind the number inside an Arabic sentence. */
export const percent = (value) => `\u2066${number(value)}%\u2069`;
