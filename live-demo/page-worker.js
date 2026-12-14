/**
 * Runs the UniBus PHP engine in a normal web worker. index.html uses it in browsers
 * that cannot use service workers (for example the in-app browsers of LinkedIn,
 * Instagram or WhatsApp). The page sends each request here and shows the result.
 */

import { createPhp } from './engine.js';

const php = createPhp(new URL('../src/', self.location.href));

self.addEventListener('message', async event => {
    const { id, url, method, headers, body } = event.data;
    try {
        const init = { method, headers };
        if (body !== null && body !== undefined && method !== 'GET' && method !== 'HEAD') init.body = body;
        const response = await php.request(new Request(url, init));
        const data = await response.arrayBuffer();
        self.postMessage({ id, status: response.status, headers: [...response.headers], body: data }, [data]);
    } catch (error) {
        self.postMessage({ id, error: String(error && error.message || error) });
    }
});
