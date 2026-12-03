import { http, HttpResponseError } from '@inertiajs/core';

export type ApiRoute = { url: string; method: string };

export type Paginated<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
};

export type Wrapped<T> = { data: T };

export class ApiError extends Error {
    constructor(
        message: string,
        readonly status: number,
        readonly errors: Record<string, string[]> = {},
        readonly code?: string,
    ) {
        super(message);
        this.name = 'ApiError';
    }

    /** First message for each field. */
    get fields(): Record<string, string> {
        return Object.fromEntries(
            Object.entries(this.errors).map(([field, messages]) => [
                field,
                messages[0] ?? '',
            ]),
        );
    }
}

type ErrorBody = {
    message?: string;
    errors?: Record<string, string[]>;
    code?: string;
};

function parse(text: string): unknown {
    if (text === '') {
        return undefined;
    }

    try {
        return JSON.parse(text) as unknown;
    } catch {
        return undefined;
    }
}

const FALLBACK_MESSAGES: Record<number, string> = {
    404: 'This record was not found, or you do not have access to it.',
    419: 'Your session expired. Reload the page and try again.',
    429: 'Too many requests. Wait a moment and try again.',
};

function toApiError(error: unknown): ApiError {
    if (!(error instanceof HttpResponseError)) {
        return new ApiError(
            'The server could not be reached. Check your connection and try again.',
            0,
        );
    }

    const status = error.response.status;
    const body = (parse(error.response.data) ?? {}) as ErrorBody;
    const message =
        FALLBACK_MESSAGES[status] ??
        (status >= 500 ? undefined : body.message) ??
        'Something went wrong. Try again.';

    return new ApiError(message, status, body.errors ?? {}, body.code);
}

/**
 * Same-origin JSON request with the session cookie. Inertia's client adds the
 * XSRF header.
 */
export async function api<T = void>(
    route: ApiRoute,
    data?: unknown,
    headers: Record<string, string> = {},
): Promise<T> {
    try {
        const response = await http.getClient().request({
            method: route.method as 'get',
            url: route.url,
            data,
            headers: { Accept: 'application/json', ...headers },
        });

        return parse(response.data) as T;
    } catch (error) {
        const apiError = toApiError(error);

        if (
            apiError.status === 401 &&
            !window.location.pathname.startsWith('/login')
        ) {
            window.location.assign('/login');
        }

        if (apiError.code === 'password_change_required') {
            window.location.assign('/account');
        }

        throw apiError;
    }
}

export function idempotencyKey(): string {
    return crypto.randomUUID();
}
