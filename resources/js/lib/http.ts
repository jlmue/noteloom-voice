/**
 * Plain JSON requests, for the few things that are not page visits: sending a
 * recording or a solution search to the queue and asking how far it is.
 */
export class HttpError extends Error {
    constructor(
        public readonly status: number,
        /** The first validation message, when the server sent one. */
        public readonly validationMessage: string | null,
        /** Seconds until a rate limit lets the next request through. */
        public readonly retryAfterSeconds: number | null = null,
    ) {
        super(`Request failed with status ${status}`);
    }
}

/** Laravel hands the token out in a cookie and expects it back in a header. */
function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.split('=')[1] ?? '');
}

function firstValidationMessage(body: unknown): string | null {
    const errors = (body as { errors?: Record<string, string[]> } | null)
        ?.errors;

    return Object.values(errors ?? {})[0]?.[0] ?? null;
}

/**
 * Send a request and return the `data` of the JSON answer.
 * A FormData body is sent as it is, anything else as JSON.
 *
 * @throws HttpError when the server answers with an error status
 */
export async function sendRequest<T>(
    method: 'GET' | 'POST' | 'DELETE',
    url: string,
    body?: FormData,
): Promise<T> {
    const response = await fetch(url, {
        method,
        ...(body ? { body } : {}),
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
    });

    const answer = response.status === 204 ? null : await readJson(response);

    if (!response.ok) {
        throw new HttpError(
            response.status,
            firstValidationMessage(answer),
            retryAfterSeconds(response),
        );
    }

    return (answer as { data: T } | null)?.data as T;
}

function retryAfterSeconds(response: Response): number | null {
    const seconds = Number.parseInt(
        response.headers.get('Retry-After') ?? '',
        10,
    );

    return Number.isNaN(seconds) ? null : seconds;
}

async function readJson(response: Response): Promise<unknown> {
    try {
        return await response.json();
    } catch {
        return null;
    }
}
