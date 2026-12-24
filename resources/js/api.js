import { auth } from './auth';
import { t } from './kit/i18n';
import { prefs } from './kit/prefs';

// Small wrapper around fetch for the JSON API. Laravel answers validation and domain errors
// with 422 { message, errors }, already in the language we ask for; we surface both.

export class ApiError extends Error {
    constructor(message, errors = {}, status = 0) {
        super(message);
        this.errors = errors;
        this.status = status;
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
            headers: {
                Accept: 'application/json',
                'Accept-Language': prefs.locale,
                'Content-Type': 'application/json',
                ...(auth.token && { Authorization: `Bearer ${auth.token}` }),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new ApiError(t('errors.network'));
    }

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        if (response.status === 401) auth.setToken(null); // expired or revoked: ask for the account again
        const written = response.status === 422 && payload.message;
        throw new ApiError(written || messageFor(response.status), payload.errors ?? {}, response.status);
    }

    return payload;
}

const data = async (...args) => (await request(...args)).data;

export const api = {
    optimize: (job) => data('POST', '/api/optimize', job),
    compareLengths: (job) => data('POST', '/api/compare-lengths', job),
    presets: () => data('GET', '/api/presets'),
    windowTypes: () => data('GET', '/api/windows/types'),
    windowCutList: (window) => data('POST', '/api/windows/cut-list', window),

    login: async (credentials) => (await request('POST', '/api/login', credentials)).token,
    logout: () => request('POST', '/api/logout'),

    /** One page of the list: { data, meta }. */
    plans: (page) => request('GET', `/api/plans?page=${page}`),
    plan: (id) => data('GET', `/api/plans/${id}`),
    savePlan: (plan) => data('POST', '/api/plans', plan),
    updatePlan: (id, plan) => data('PUT', `/api/plans/${id}`, plan),
    deletePlan: (id) => request('DELETE', `/api/plans/${id}`),
    cutPlan: (id) => data('POST', `/api/plans/${id}/cut`),

    report: () => data('GET', '/api/report'),

    offcuts: () => data('GET', '/api/offcuts'),
    saveOffcuts: (offcuts) => data('PUT', '/api/offcuts', { offcuts }),
};
