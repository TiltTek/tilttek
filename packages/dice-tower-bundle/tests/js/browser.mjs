/**
 * What the tower asks of a browser, driven by the tests: the hub connections it opened, the reads of the log, the
 * timers, and the few elements it writes.
 */
export const opened = { sources: [], reads: [], timers: new Map() };

class FakeEventSource {
    static OPEN = 1;
    static CLOSED = 2;
    readyState = 0;
    listeners = {};

    constructor(url) {
        this.url = url;
        opened.sources.push(this);
    }

    addEventListener(name, listener) {
        this.listeners[name] = listener;
    }

    open() {
        this.readyState = FakeEventSource.OPEN;
        this.listeners.open();
    }

    fail() {
        this.readyState = 0;
        this.listeners.error();
    }

    /** An answer of the hub that refuses, after which a browser never connects again by itself. */
    refuse() {
        this.readyState = FakeEventSource.CLOSED;
        this.listeners.error();
    }

    push(message) {
        this.listeners.message({ data: JSON.stringify(message) });
    }

    close() {
        this.readyState = FakeEventSource.CLOSED;
    }
}

class FakeElement {
    children = [];
    dataset = {};
    textContent = '';

    constructor(tag = 'div') {
        this.tag = tag;
    }

    /** The markup of the element, without its attributes other than the class. */
    get html() {
        const name = undefined === this.className ? '' : ` class="${this.className}"`;
        const inside = this.children.map((child) => (child instanceof FakeElement ? child.html : child)).join('');

        return `<${this.tag}${name}>${this.textContent}${inside}</${this.tag}>`;
    }

    append(...children) {
        for (const child of children) {
            if (child instanceof FakeElement) {
                child.parent = this;
            }
            this.children.push(child);
        }
    }

    get firstElementChild() {
        return this.children[0];
    }

    remove() {
        this.parent.children.splice(this.parent.children.indexOf(this), 1);
    }
}

export function element(tag) {
    return new FakeElement(tag);
}

export function installBrowser() {
    opened.sources = [];
    opened.reads = [];
    opened.timers = new Map();
    let timers = 0;

    globalThis.EventSource = FakeEventSource;
    globalThis.document = { createElement: element };
    // The signal is left to the controller: an answer already on its way is given even after an abort.
    globalThis.fetch = (url) =>
        new Promise((resolve, reject) => {
            opened.reads.push({
                url,
                answer: (body, status = 200) => resolve({ ok: status < 300, status, json: async () => body }),
                fail: () => reject(new TypeError('Failed to fetch')),
            });
        });
    globalThis.setTimeout = (callback, delay) => {
        timers += 1;
        opened.timers.set(timers, { callback, delay });

        return timers;
    };
    globalThis.clearTimeout = (timer) => opened.timers.delete(timer);
}

/** Runs the only timer waiting, and gives its delay. */
export function elapse() {
    const [[timer, { callback, delay }], ...others] = opened.timers;

    if (others.length > 0) {
        throw new Error('Several timers are waiting.');
    }
    opened.timers.delete(timer);
    callback();

    return delay;
}

/** Lets the promises already settled call their handlers. */
export async function settle() {
    for (let turn = 0; turn < 20; turn += 1) {
        await Promise.resolve();
    }
}
