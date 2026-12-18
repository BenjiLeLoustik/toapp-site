import Text from '@helper/Text';

export class RequestError extends Error {
    constructor(message, status = 0, data = {}) {
        super(message);
        this.name = 'RequestError';
        this.status = status;
        this.data = data;
    }
}

export default class Request {
    static TIMEOUT = 15000;
    static TOKEN_SELECTOR = 'meta[name="csrf-token"]';
    static TOKEN_HEADER = 'X-CSRF-TOKEN';
    static SAFE_METHODS = ['GET', 'HEAD'];

    static get(url, query = {}, options = {}) {
        return Request.send(url, {...options, method: 'GET', query});
    }

    static post(url, body = {}, options = {}) {
        return Request.send(url, {...options, method: 'POST', body});
    }

    static put(url, body = {}, options = {}) {
        return Request.send(url, {...options, method: 'PUT', body});
    }

    static patch(url, body = {}, options = {}) {
        return Request.send(url, {...options, method: 'PATCH', body});
    }

    static delete(url, body = null, options = {}) {
        return Request.send(url, {...options, method: 'DELETE', body});
    }

    static async download(url, body) {
        let response;

        try {
            response = await fetch(Request.url(url), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json, */*',
                    'X-Requested-With': 'XMLHttpRequest',
                    [Request.TOKEN_HEADER]: Request.token(),
                },
                body,
            });
        } catch {
            throw new RequestError(Text.get('request.network'));
        }

        const disposition = response.headers.get('Content-Disposition') ?? '';

        if (!response.ok || !disposition.startsWith('attachment')) {
            const data = await Request.parse(response);

            throw new RequestError(data.error ?? data.message ?? Text.get('request.error'), response.status, data);
        }

        try {
            return {
                blob: await response.blob(),
                name: disposition.match(/filename="?([^";]+)"?/)?.[1] ?? '',
            };
        } catch {
            throw new RequestError(Text.get('request.network'));
        }
    }

    static async send(url, {method = 'GET', query = {}, body = null, headers = {}, timeout = Request.TIMEOUT, signal = null} = {}) {
        const verb = method.toUpperCase();
        const controller = new AbortController();
        let timedOut = false;

        const timer = window.setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, timeout);

        signal?.addEventListener('abort', () => controller.abort(), {once: true});

        const init = {
            method: verb,
            credentials: 'same-origin',
            signal: controller.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...headers,
            },
        };

        if (!Request.SAFE_METHODS.includes(verb)) {
            init.headers[Request.TOKEN_HEADER] = Request.token();
            Request.attach(init, body);
        }

        let response;

        try {
            response = await fetch(Request.url(url, query), init);
        } catch (error) {
            if (signal?.aborted) {
                throw error;
            }

            throw new RequestError(Text.get(timedOut ? 'request.timeout' : 'request.network'));
        } finally {
            window.clearTimeout(timer);
        }

        const data = await Request.parse(response);

        if (!response.ok) {
            throw new RequestError(data.error ?? data.message ?? Text.get('request.error'), response.status, data);
        }

        return data;
    }

    static async stream(url, body, onMessage) {
        let response;

        try {
            response = await fetch(Request.url(url), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/x-ndjson, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [Request.TOKEN_HEADER]: Request.token(),
                },
                body,
            });
        } catch {
            throw new RequestError(Text.get('request.network'));
        }

        if (!response.ok || !(response.headers.get('Content-Type') ?? '').includes('ndjson')) {
            const data = await Request.parse(response);

            throw new RequestError(data.error ?? data.message ?? Text.get('request.error'), response.status, data);
        }

        const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
        let buffer = '';

        while (true) {
            const { value, done } = await Request.read(reader);
            const lines = (buffer + (value ?? '')).split('\n');

            buffer = done ? '' : lines.pop();
            lines.filter((line) => line.trim() !== '').forEach((line) => onMessage(Request.message(line)));

            if (done) {
                return;
            }
        }
    }

    static async read(reader) {
        try {
            return await reader.read();
        } catch {
            throw new RequestError(Text.get('request.network'));
        }
    }

    static message(line) {
        try {
            return JSON.parse(line);
        } catch {
            throw new RequestError(Text.get('request.error'));
        }
    }

    static token() {
        return document.querySelector(Request.TOKEN_SELECTOR)?.content ?? '';
    }

    static url(url, query = {}) {
        const target = new URL(url, window.location.href);

        Object.entries(query ?? {}).forEach(([name, value]) => {
            if (value !== null && value !== undefined) {
                target.searchParams.set(name, value);
            }
        });

        return target.href;
    }

    static attach(init, body) {
        if (body === null || body === undefined) {
            return;
        }

        if (body instanceof FormData || body instanceof URLSearchParams || body instanceof Blob) {
            init.body = body;

            return;
        }

        init.headers['Content-Type'] = 'application/json';
        init.body = JSON.stringify(body);
    }

    static async parse(response) {
        if ((response.headers.get('Content-Type') ?? '').includes('application/json')) {
            return response.json().catch(() => ({}));
        }

        return response.redirected ? {redirect: response.url} : {};
    }
}