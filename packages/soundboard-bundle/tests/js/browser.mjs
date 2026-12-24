/**
 * What the player asks of a browser, driven by the tests: the sounds and the hub connections it opened, in order.
 */
export const opened = { sounds: [], sources: [] };

/** What the server answers to the renewal of a subscription, and how many times it was asked. */
export const server = { asked: 0, answer: null };

export function answers(status, body) {
    server.answer = async () => ({
        ok: status < 300,
        status,
        json: async () => ('string' === typeof body ? JSON.parse(body) : body),
    });
}

/** The error `play()` rejects with, by the address of the sound. */
export const refusals = new Map();

class FakeTarget {
    listeners = {};

    addEventListener(name, listener) {
        this.listeners[name] = listener;
    }

    emit(name, event = {}) {
        this.listeners[name]?.(event);
    }
}

class FakeAudio extends FakeTarget {
    volume = 1;
    loop = false;
    src = '';
    isPaused = true;

    constructor() {
        super();
        opened.sounds.push(this);
    }

    play() {
        this.isPaused = false;
        const name = refusals.get(this.src);

        return name ? Promise.reject(Object.assign(new Error(name), { name })) : Promise.resolve();
    }

    pause() {
        this.isPaused = true;
    }
}

class FakeEventSource extends FakeTarget {
    static CLOSED = 2;
    readyState = 1;

    constructor(url) {
        super();
        this.url = url;
        opened.sources.push(this);
    }

    close() {
        this.readyState = 2;
    }
}

export function installBrowser() {
    opened.sounds = [];
    opened.sources = [];
    refusals.clear();
    server.asked = 0;
    answers(200, { hub: 'https://hub.test/renewed' });
    globalThis.fetch = (url) => {
        server.asked += 1;
        server.url = url;

        return server.answer();
    };
    globalThis.Audio = FakeAudio;
    globalThis.EventSource = FakeEventSource;
    globalThis.window = { localStorage: { getItem: () => null, setItem: () => {} } };
}

/** Lets the promises already settled call their handlers. */
export async function settle() {
    for (let turn = 0; turn < 10; turn += 1) {
        await Promise.resolve();
    }
}

/** The addresses of the sounds heard now. */
export function heard() {
    return opened.sounds.filter((audio) => !audio.isPaused).map((audio) => audio.src);
}
