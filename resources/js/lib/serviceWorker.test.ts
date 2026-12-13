/// <reference types="node" />
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { runInNewContext } from 'node:vm';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

const ORIGIN = 'https://dota.test';
const source = readFileSync(resolve('public/sw.js'), 'utf8');

type Listener = (event: unknown) => void;

let listeners: Record<string, Listener>;
let store: Map<string, Response>;
let network: ReturnType<typeof vi.fn>;

const urlOf = (key: string | { url: string }) =>
    new URL(typeof key === 'string' ? key : key.url, ORIGIN).href;

beforeEach(() => {
    listeners = {};
    store = new Map([[`${ORIGIN}/offline.html`, new Response('offline')]]);
    network = vi.fn(async () => new Response('from network'));

    const cache = {
        match: async (key: string) => store.get(urlOf(key))?.clone(),
        put: async (key: string, response: Response) => {
            store.set(urlOf(key), response);
        },
        keys: async () => [...store.keys()],
        delete: async (key: string) => store.delete(urlOf(key)),
    };
    const worker = {
        location: { origin: ORIGIN },
        addEventListener: (name: string, listener: Listener) => {
            listeners[name] = listener;
        },
    };

    runInNewContext(source, {
        self: worker,
        caches: { open: async () => cache, match: cache.match },
        fetch: network,
        URL,
    });
});

/** Sends a fetch event; resolves to null when the worker leaves it alone. */
async function request(path: string, options: object = {}) {
    let answer: Promise<Response> | null = null;
    const pending: Promise<unknown>[] = [];

    listeners.fetch({
        request: {
            url: urlOf(path),
            method: 'GET',
            mode: 'cors',
            ...options,
        },
        respondWith: (response: Promise<Response>) => (answer = response),
        waitUntil: (promise: Promise<unknown>) => pending.push(promise),
    });

    const response = await (answer as Promise<Response> | null);
    await Promise.all(pending);

    return response === null ? null : response.text();
}

describe('service worker', () => {
    it('never stores pages, which can hold account data', async () => {
        const before = store.size;

        expect(await request('/settings/profile', { mode: 'navigate' })).toBe(
            'from network',
        );
        expect(store.size).toBe(before);
    });

    it('shows the offline page when a navigation fails', async () => {
        network.mockRejectedValue(new TypeError('offline'));

        expect(await request('/heroes', { mode: 'navigate' })).toBe('offline');
    });

    it('leaves data requests and other origins to the network', async () => {
        expect(await request('/heroes')).toBeNull();
        expect(await request('/api/items')).toBeNull();
        expect(
            await request('https://example.com/build/assets/a.js'),
        ).toBeNull();
        expect(
            await request('/build/assets/a.js', { method: 'POST' }),
        ).toBeNull();
    });

    it('serves build files from the cache after the first visit', async () => {
        await request('/build/assets/app-abc.js');
        network.mockRejectedValue(new TypeError('offline'));

        expect(await request('/build/assets/app-abc.js')).toBe('from network');
        expect(network).toHaveBeenCalledTimes(1);
    });

    it('refreshes a cached icon in the background', async () => {
        await request('/icons/items/a.png');
        network.mockImplementation(async () => new Response('new icon'));

        expect(await request('/icons/items/a.png')).toBe('from network');
        expect(await request('/icons/items/a.png')).toBe('new icon');
    });
});
