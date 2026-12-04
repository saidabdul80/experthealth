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

    return responseError(error.response.status, error.response.data);
}

function responseError(status: number, text: string): ApiError {
    const body = (parse(text) ?? {}) as ErrorBody;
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
        throw redirecting(toApiError(error));
    }
}

/** Sends the visitor where they need to go when the session no longer allows this. */
function redirecting(error: ApiError): ApiError {
    if (
        error.status === 401 &&
        !window.location.pathname.startsWith('/login')
    ) {
        window.location.assign('/login');
    }

    if (error.code === 'password_change_required') {
        window.location.assign('/account');
    }

    return error;
}

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((item) => item.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

type StreamEvent =
    | { event: 'reply'; data: { text: string } }
    | { event: 'done'; data: unknown }
    | { event: 'error'; data: { status: number; message: string } };

function parseEvent(block: string): StreamEvent | null {
    const line = (name: string): string =>
        block
            .split('\n')
            .find((item) => item.startsWith(`${name}: `))
            ?.slice(name.length + 2) ?? '';
    const data = parse(line('data'));

    return data === undefined
        ? null
        : ({ event: line('event'), data } as StreamEvent);
}

/**
 * Like `api`, for a request that sends text while it is written. The text is
 * provisional: the resolved value is the result that counts.
 */
export async function apiStream<T>(
    route: ApiRoute,
    data: unknown,
    headers: Record<string, string>,
    onText: (text: string) => void,
): Promise<T> {
    const lost = (): ApiError => toApiError(null);
    const response = await fetch(route.url, {
        method: route.method,
        credentials: 'same-origin',
        headers: {
            Accept: 'text/event-stream',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
            ...headers,
        },
        body: JSON.stringify(data),
    }).catch(() => {
        throw lost();
    });

    if (!response.ok || !response.body) {
        throw redirecting(
            responseError(response.status, await response.text()),
        );
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';

    for (;;) {
        const chunk = await reader.read().catch(() => {
            throw lost();
        });
        buffer += decoder.decode(chunk.value, { stream: !chunk.done });
        const blocks = buffer.split('\n\n');
        buffer = blocks.pop() ?? '';

        for (const block of blocks) {
            const message = parseEvent(block);

            if (message?.event === 'reply') {
                onText(message.data.text);
            } else if (message?.event === 'done') {
                return message.data as T;
            } else if (message?.event === 'error') {
                throw new ApiError(message.data.message, message.data.status);
            }
        }

        if (chunk.done) {
            throw lost();
        }
    }
}

export function idempotencyKey(): string {
    return crypto.randomUUID();
}
