import { test } from 'node:test';
import assert from 'node:assert/strict';
import { LiveSignals } from '../../assets/src/lib/live.js';

class Source {
    static opened = [];

    constructor(url) {
        this.url = url;
        this.listeners = {};
        this.closed = false;
        Source.opened.push(this);
    }

    addEventListener(name, listener) {
        this.listeners[name] = listener;
    }

    close() {
        this.closed = true;
    }
}

const settled = () => new Promise((resolve) => setImmediate(resolve));

/**
 * A screen whose requests wait to be answered, and whose timers wait to be run.
 */
function screen(options = {}) {
    Source.opened = [];
    const requests = [];
    const timers = new Map();
    const received = [];
    let offline = 0;
    let next = 0;
    const live = new LiveSignals(
        {
            feedUrl: '/signals?game-master=1',
            renewUrl: '/subscription',
            receive: (signal) => received.push(signal.id),
            offline: () => {
                offline += 1;
            },
            ...options,
        },
        {
            location: { href: 'https://table.test/' },
            EventSource: Source,
            fetch: (url, { signal }) => {
                const request = { url: String(url), signal };
                request.answer = new Promise((resolve, reject) => {
                    request.json = (body, ok = true) => resolve({ ok, json: async () => body });
                    request.fail = () => reject(new TypeError('Failed to fetch'));
                });
                requests.push(request);

                return request.answer;
            },
            setTimeout: (run, delay) => {
                next += 1;
                timers.set(next, { run, delay });

                return next;
            },
            clearTimeout: (id) => timers.delete(id),
        },
    );

    return {
        live,
        requests,
        received,
        offline: () => offline,
        delays: () => Array.from(timers.values(), ({ delay }) => delay),
        elapse: (delay) => {
            const [id, { run }] = Array.from(timers).find(([, timer]) => timer.delay === delay);
            timers.delete(id);
            run();
        },
    };
}

test('a signal pushed by the hub does not hide an older one it missed', async () => {
    const page = screen({ last: '2026-11-12T20:00:00+00:00' });
    page.live.start('https://hub.test/', 300);
    Source.opened[0].listeners.message({ data: '{"id":"x","raised_at":"2026-11-12T20:00:20+00:00"}' });
    Source.opened[0].listeners.message({ data: 'not a signal' });

    Source.opened[0].listeners.open();
    assert.equal(
        page.requests[0].url,
        'https://table.test/signals?game-master=1&after=2026-11-12T20%3A00%3A00%2B00%3A00',
    );
    page.requests[0].json({ signals: [{ id: 'door', raised_at: '2026-11-12T20:00:10+00:00' }] });
    await settled();
    assert.deepEqual(page.received, ['x', 'door']);

    Source.opened[0].listeners.open();
    assert.match(page.requests[1].url, /after=2026-11-12T20%3A00%3A10/);
});

test('the game master screen reads the feed again and again, the others never', async () => {
    const page = screen({ pollIn: 30 });
    page.live.start('https://hub.test/', 300);
    assert.deepEqual(page.delays(), [301_000, 30_000]);

    page.elapse(30_000);
    page.requests[0].fail();
    await settled();
    assert.equal(page.offline(), 0);
    assert.deepEqual(page.delays(), [301_000, 30_000]);

    const table = screen();
    table.live.start('https://hub.test/', 300);
    assert.deepEqual(table.delays(), [301_000]);
});

test('a renewal listens to the new topics, or stops everything for a viewer who left the table', async () => {
    const page = screen({ pollIn: 30 });
    page.live.start('https://hub.test/1', 300);
    page.elapse(301_000);
    page.requests[0].json({ hub: 'https://hub.test/2', renew_in: 200 });
    await settled();
    assert.deepEqual(
        Source.opened.map(({ url, closed }) => [url, closed]),
        [
            ['https://hub.test/1', true],
            ['https://hub.test/2', false],
        ],
    );

    page.elapse(201_000);
    page.requests[1].json({}, false);
    await settled();
    assert.equal(Source.opened[1].closed, true);
    assert.equal(page.offline(), 1);
    assert.deepEqual(page.delays(), []);
});

test('a renewal that fails is tried again', async () => {
    const page = screen();
    page.live.start('https://hub.test/', 300);
    page.elapse(301_000);
    page.requests[0].fail();
    await settled();
    assert.equal(page.offline(), 1);
    assert.deepEqual(page.delays(), [11_000]);
});

for (const [outcome, settle] of [
    ['answered', (request) => request.json({ hub: 'https://hub.test/2', renew_in: 300, signals: [{ id: 'late' }] })],
    ['refused', (request) => request.json({}, false)],
    ['lost', (request) => request.fail()],
]) {
    test(`a screen left does nothing with a request ${outcome} afterwards`, async () => {
        const page = screen({ pollIn: 30 });
        page.live.start('https://hub.test/', 300);
        page.elapse(301_000);
        page.elapse(30_000);
        Source.opened[0].listeners.open();
        page.live.stop();
        assert.equal(page.requests.length, 3);
        assert.ok(page.requests.every(({ signal }) => signal.aborted));

        page.requests.forEach(settle);
        await settled();
        assert.deepEqual(
            Source.opened.map(({ closed }) => closed),
            [true],
        );
        assert.deepEqual([page.received, page.offline(), page.delays()], [[], 0, []]);
    });
}
