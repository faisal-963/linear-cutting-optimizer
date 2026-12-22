import { t } from './kit/i18n';
import { prefs } from './kit/prefs';

// Small wrapper around fetch for the JSON API. Laravel answers validation and domain errors
// with 422 { message, errors }, already in the language we ask for; we surface both.

export class ApiError extends Error {
    constructor(message, errors = {}) {
        super(message);
        this.errors = errors;
    }
}

/** Laravel's own texts for these statuses exist in English only, so they are translated here. */
function messageFor(status) {
    if ([401, 403, 404, 429].includes(status)) return t(`errors.${status}`);
    return status >= 500 ? t('errors.500') : t('errors.other', { status });
}

async function request(method, url, body) {
    let response;
    try {
        response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'Accept-Language': prefs.locale, 'Content-Type': 'application/json' },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new ApiError(t('errors.network'));
    }

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        const written = response.status === 422 && payload.message;
        throw new ApiError(written || messageFor(response.status), payload.errors ?? {});
    }

    return payload.data;
}

export const api = {
    optimize: (job) => request('POST', '/api/optimize', job),
    presets: () => request('GET', '/api/presets'),
    windowTypes: () => request('GET', '/api/windows/types'),
    windowCutList: (window) => request('POST', '/api/windows/cut-list', window),
};
