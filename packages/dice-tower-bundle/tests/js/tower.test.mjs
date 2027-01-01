import { beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import Tower from '../../assets/src/tower_controller.js';
import { elapse, element, installBrowser, opened, settle } from './browser.mjs';

const HUB = 'https://hub.test/?match=0';
const RENEWED = 'https://hub.test/?match=1';
const entry = (position) => ({ position, roller: null, results: [] });
const page = (positions, { more = false, hub = HUB } = {}) => ({ entries: positions.map(entry), more, hub });

function tower(values = {}) {
    const controller = new Tower();

    Object.assign(controller, {
        hubValue: HUB,
        entriesUrlValue: '/entries',
        lastValue: 0,
        facesValue: {},
        namesValue: {},
        droppedValue: 'not counted',
        partialValue: 'des dés ne sont pas listés',
        groupValue: 'groupe %number% : %total%',
        offlineValue: 'offline',
        stoppedValue: 'stopped',
        limitValue: 200,
        hasEmptyTarget: false,
        hasStatusTarget: true,
        statusTarget: { textContent: '' },
        entriesTarget: element(),
        dispatched: [],
        dispatch: (name, { detail }) => controller.dispatched.push(detail.entry.position),
        ...values,
    });

    return controller;
}

const shown = (controller) => controller.entriesTarget.children.map((item) => Number(item.dataset.position));
const status = (controller) => controller.statusTarget.textContent;
const source = () => opened.sources.at(-1);

async function answer(body, code = 200) {
    opened.reads.at(-1).answer(body, code);
    await settle();
}

beforeEach(installBrowser);

test('the missed entries come before those pushed while they were read, each once', async () => {
    const controller = tower({ lastValue: 2 });
    controller.connect();
    source().open();
    source().push(entry(4));
    source().push(entry(5));

    assert.deepEqual(shown(controller), []);
    assert.equal(opened.reads[0].url, '/entries?after=2');
    await answer(page([3, 4]));

    assert.deepEqual(shown(controller), [3, 4, 5]);
    source().push(entry(6));
    assert.deepEqual(controller.dispatched, [3, 4, 5, 6]);
    assert.equal(opened.reads.length, 1);
});

for (const [name, fail] of [
    ['the network', () => opened.reads.at(-1).fail()],
    ['the server', () => opened.reads.at(-1).answer({}, 500)],
    ['an answer that is not the log', () => opened.reads.at(-1).answer(null)],
    ['an answer without entries', () => opened.reads.at(-1).answer({ hub: HUB })],
]) {
    test(`a read that ${name} fails is tried again, and no entry goes past those missed`, async () => {
        const controller = tower({ lastValue: 2 });
        controller.connect();
        source().open();
        source().push(entry(5));
        fail();
        await settle();
        source().push(entry(6));

        assert.deepEqual(shown(controller), []);
        assert.equal(status(controller), 'offline');
        assert.equal(elapse(), 1000);
        assert.equal(opened.reads[1].url, '/entries?after=2');
        await answer(page([3, 4, 5]));

        assert.deepEqual(shown(controller), [3, 4, 5, 6]);
        assert.equal(status(controller), '');
        assert.equal(opened.timers.size, 0);
    });
}

test('the reads tried again are spaced out, up to thirty seconds, until one succeeds', async () => {
    const controller = tower();
    const delays = [];
    controller.connect();
    source().open();

    for (let failure = 0; failure < 7; failure += 1) {
        await answer({}, 503);
        delays.push(elapse());
    }

    assert.deepEqual(delays, [1000, 2000, 4000, 8000, 16_000, 30_000, 30_000]);
    await answer(page([1]));
    source().open();
    await answer({}, 503);
    assert.equal(elapse(), 1000);
});

test('every page of a long absence is read before the entries pushed meanwhile', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().push(entry(6));
    await answer(page([1, 2], { more: true }));

    assert.deepEqual(shown(controller), [1, 2]);
    assert.equal(opened.reads[1].url, '/entries?after=2');
    source().push(entry(7));
    await answer(page([4, 5], { more: true }));
    await answer(page([6]));

    assert.deepEqual(shown(controller), [1, 2, 4, 5, 6, 7]);
    assert.equal(opened.reads.length, 3);
});

test('a page that says there is more without going further ends the read', async () => {
    const controller = tower({ lastValue: 2 });
    controller.connect();
    source().open();
    await answer(page([2], { more: true }));

    assert.equal(opened.reads.length, 1);
    assert.equal(status(controller), '');
});

test('a topic renewed during a read is subscribed to at the address of a new read', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().push({ renewed: true });

    assert.equal(opened.sources[0].readyState, EventSource.CLOSED);
    assert.equal(opened.reads.length, 2);
    opened.reads[0].answer(page([1]));
    await settle();
    assert.equal(opened.sources.length, 1);
    await answer(page([1, 2], { hub: RENEWED }));

    assert.equal(opened.sources.length, 2);
    assert.equal(source().url, RENEWED);
    assert.equal(controller.hubValue, RENEWED);
    source().open();
    source().push(entry(4));
    await answer(page([3, 4], { hub: RENEWED }));
    assert.deepEqual(shown(controller), [1, 2, 3, 4]);
    assert.equal(status(controller), '');
    assert.equal(opened.sources.length, 2);
});

test('a renewal whose read fails is subscribed to once a read succeeds', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer(page([]));
    source().push({ renewed: true });
    await answer({}, 502);

    assert.equal(status(controller), 'offline');
    elapse();
    await answer(page([], { hub: RENEWED }));
    assert.equal(source().url, RENEWED);
});

test('a renewal whose notice was lost is found when the connection comes back', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer(page([1]));
    source().fail();
    assert.equal(status(controller), 'offline');
    source().open();
    await answer(page([2], { hub: RENEWED }));

    assert.equal(opened.sources[0].readyState, EventSource.CLOSED);
    assert.equal(source().url, RENEWED);
    assert.equal(status(controller), 'offline');
    source().open();
    await answer(page([3], { hub: RENEWED }));
    assert.deepEqual(shown(controller), [1, 2, 3]);
    assert.equal(status(controller), '');
});

test('the connection is said lost until the missed entries are read', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer(page([]));
    source().fail();
    source().open();

    assert.equal(status(controller), 'offline');
    await answer(page([1]));
    assert.equal(status(controller), '');
});

test('a connection lost again during the read is still said lost after it', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().fail();
    await answer(page([1]));

    assert.deepEqual(shown(controller), [1]);
    assert.equal(status(controller), 'offline');
});

for (const code of [401, 403]) {
    test(`a viewer refused with ${code} is told that the live rolls have stopped`, async () => {
        const controller = tower();
        controller.connect();
        source().open();
        source().push({ renewed: true });
        await answer({}, code);

        assert.equal(status(controller), 'stopped');
        assert.equal(opened.timers.size, 0);
        assert.equal(opened.sources.length, 1);
    });
}

test('a viewer refused when the connection comes back is disconnected', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer({}, 403);

    assert.equal(source().readyState, EventSource.CLOSED);
    assert.equal(status(controller), 'stopped');
});

test('a tower that left the page opens nothing when an answer comes late', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().push({ renewed: true });
    controller.disconnect();
    await answer(page([1], { hub: RENEWED }));

    assert.equal(opened.sources.length, 1);
    assert.deepEqual(shown(controller), []);
});

test('a tower that left the page no longer tries to read', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer({}, 500);
    controller.disconnect();

    assert.equal(opened.timers.size, 0);
});

test('a tower put back on the page leaves the reads of its first stay aside', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().push({ renewed: true });
    controller.disconnect();
    controller.connect();
    await answer(page([1], { hub: RENEWED }));

    assert.equal(opened.sources.length, 2);
    source().open();
    source().push(entry(2));
    await answer(page([1], { hub: RENEWED }));
    assert.deepEqual(shown(controller), [1]);
    assert.equal(source().url, RENEWED);
    source().open();
    await answer(page([2], { hub: RENEWED }));
    assert.deepEqual(shown(controller), [1, 2]);
});

test('without the route of the missed entries, the entries pushed are shown at once', () => {
    const controller = tower({ entriesUrlValue: '' });
    controller.connect();
    source().fail();
    source().open();
    assert.equal(status(controller), '');
    source().push(entry(3));
    assert.deepEqual(shown(controller), [3]);
    source().push({ renewed: true });

    assert.equal(status(controller), 'stopped');
    assert.equal(opened.reads.length, 0);
});

test('without a hub, nothing is opened', () => {
    tower({ hubValue: '' }).connect();

    assert.equal(opened.sources.length, 0);
});

test('a hub that refuses the connection is subscribed to again after a read', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    await answer(page([1]));
    source().refuse();

    assert.equal(status(controller), 'offline');
    assert.equal(opened.sources.length, 1);
    assert.equal(elapse(), 1000);
    await answer(page([2]));

    assert.equal(opened.sources.length, 2);
    assert.equal(source().url, HUB);
    source().open();
    await answer(page([3]));
    assert.deepEqual(shown(controller), [1, 2, 3]);
    assert.equal(status(controller), '');
});

test('a hub that always refuses is asked less and less often, until it accepts', async () => {
    const controller = tower();
    const delays = [];
    controller.connect();

    for (let refusal = 0; refusal < 7; refusal += 1) {
        source().refuse();
        delays.push(elapse());
        await answer(page([]));
    }

    assert.deepEqual(delays, [1000, 2000, 4000, 8000, 16_000, 30_000, 30_000]);
    source().open();
    await answer(page([]));
    source().refuse();
    assert.equal(elapse(), 1000);
});

test('a hub that refuses during a read leaves that read aside', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().refuse();
    await answer(page([1]));

    assert.equal(opened.sources.length, 1);
    elapse();
    await answer(page([1]));
    assert.equal(opened.sources.length, 2);
    assert.deepEqual(shown(controller), [1]);
});

test('a tower that left the page no longer waits for the hub', () => {
    const controller = tower();
    controller.connect();
    source().refuse();
    controller.disconnect();

    assert.equal(opened.timers.size, 0);
});

test('without the route, a hub that refuses stops the live rolls', () => {
    const controller = tower({ entriesUrlValue: '' });
    controller.connect();
    source().refuse();

    assert.equal(status(controller), 'stopped');
    assert.equal(opened.timers.size, 0);
});

test('a renewed topic the log gives no address for stops the live rolls', async () => {
    const controller = tower();
    controller.connect();
    source().open();
    source().push({ renewed: true });
    await answer(page([1], { hub: null }));

    assert.deepEqual(shown(controller), [1]);
    assert.equal(status(controller), 'stopped');
});

test('a page that does not know the words of a stop says the connection lost', async () => {
    const controller = tower({ stoppedValue: '' });
    controller.connect();
    source().open();
    await answer({}, 403);

    assert.equal(status(controller), 'offline');
});

const grouped = JSON.parse(readFileSync(new URL('../Unit/Fixture/groups.json', import.meta.url), 'utf8'));

for (const { notation, entry: result, html } of grouped) {
    test(`the dice of ${notation} are written as the template writes them`, () => {
        const controller = tower({ droppedValue: 'non compté', facesValue: { coin: { tails: 'Tails' } } });
        controller.add([{ position: 1, roller: null, results: [result] }]);

        assert.equal(controller.entriesTarget.children[0].children[0].html, html);
    });
}

test('a text a roll gives is written in the words of the page', () => {
    const controller = tower({ textsValue: { 'gem.ruby': 'Rubis' } });
    controller.add([{ position: 1, results: [{ expression: '1d{gem}', output: ['gem.ruby'] }] }]);

    assert.match(controller.entriesTarget.children[0].children[0].html, /<output>Rubis<\/output>/);
});

test('a detail that was cut says so on the page and in its sentence', () => {
    const texts = [];
    const controller = tower({ dispatch: (name, { detail }) => texts.push(detail.text) });
    controller.add([{ position: 1, results: [{ expression: '501d6', total: 1800, partial: true }] }]);

    assert.equal(
        controller.entriesTarget.children[0].children[0].html,
        '<span class="tilttek-dice-tower__result"><code>501d6</code> = <output>1800</output> <span class="tilttek-dice-tower__partial">(des dés ne sont pas listés)</span></span>',
    );
    assert.deepEqual(texts, ['501d6 = 1800 (des dés ne sont pas listés)']);
});
