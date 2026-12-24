import { beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import Player from '../../assets/src/player_controller.js';
import { answers, heard, installBrowser, opened, refusals, server, settle } from './browser.mjs';

const AMBIENCE = {
    action: 'ambience',
    channel: 'ambience',
    name: 'Forest',
    loop: { url: 'forest.ogg', volume: 100 },
    layers: [{ url: 'crow.ogg', volume: 100, min_gap: 5, max_gap: 5 }],
};
const PLAYLIST = {
    action: 'playlist',
    channel: 'music',
    name: 'Tavern',
    steps: [[{ name: 'Jig', url: 'jig.ogg', volume: 100 }], [{ name: 'Reel', url: 'reel.ogg', volume: 100 }]],
};

function player() {
    const controller = new Player();

    Object.assign(controller, {
        volumeTargets: [],
        scriptTargets: [],
        hasJoinTarget: true,
        joinTarget: { hidden: true },
        hasStatusTarget: true,
        statusTarget: { textContent: '' },
        hubValue: 'https://hub.test',
        renewUrlValue: '/soundboard/table:7/subscription',
        tableValue: 'table:7',
        hiddenValue: 'A hidden sound',
        joinedValue: 'joined',
        offlineValue: 'offline',
        refusedValue: 'refused',
        blockedValue: 'blocked',
        failedValue: 'failed',
        silenceValue: 'silence',
    });
    controller.connect();

    return controller;
}

function press(controller, cue) {
    controller.receive(JSON.stringify(cue));
}

function named(url) {
    return opened.sounds.filter((audio) => url === audio.src);
}

beforeEach((context) => {
    installBrowser();
    context.mock?.timers.reset();
});

test('the music leaves the layers of the ambience playing', (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    press(controller, AMBIENCE);
    press(controller, PLAYLIST);
    press(controller, { action: 'stop', channel: 'music' });
    context.mock.timers.tick(5000);
    context.mock.timers.tick(5000);

    assert.equal(named('crow.ogg').length, 2);

    press(controller, { action: 'stop', channel: 'ambience' });
    context.mock.timers.tick(20_000);

    assert.equal(named('crow.ogg').length, 2);
});

test('an ambience, started or stopped, leaves the playlist going on', async () => {
    const controller = player();

    press(controller, PLAYLIST);
    press(controller, AMBIENCE);
    press(controller, { action: 'stop', channel: 'ambience' });
    named('jig.ogg')[0].emit('ended');
    await settle();

    assert.equal(named('reel.ogg').length, 1);
});

test('a stopped playlist plays no further step', async () => {
    const controller = player();

    press(controller, PLAYLIST);
    press(controller, { action: 'stop', channel: null });
    named('jig.ogg')[0].emit('ended');
    await settle();

    assert.equal(named('reel.ogg').length, 0);
    assert.deepEqual(heard(), []);
});

test('a track that cannot be read gives way to the next, once', async () => {
    refusals.set('jig.ogg', 'NotSupportedError');
    const controller = player();

    press(controller, PLAYLIST);
    named('jig.ogg')[0].emit('error');
    await settle();

    assert.equal(named('reel.ogg').length, 1);
    assert.equal(controller.statusTarget.textContent, 'failed');
});

test('a track without an address gives way to the next', async () => {
    const controller = player();

    press(controller, { ...PLAYLIST, steps: [[{ name: 'Lost' }], PLAYLIST.steps[1]] });
    await settle();

    assert.equal(named('reel.ogg').length, 1);
    assert.equal(controller.statusTarget.textContent, 'failed');
});

test('a sound the browser blocks is said to be blocked, and the playlist does not run through in silence', async () => {
    refusals.set('jig.ogg', 'NotAllowedError');
    const controller = player();

    press(controller, PLAYLIST);
    await settle();

    assert.equal(controller.statusTarget.textContent, 'blocked');
    assert.equal(named('reel.ogg').length, 0);
});

test('a sound silenced before it starts is not said to have failed', async () => {
    refusals.set('jig.ogg', 'AbortError');
    const controller = player();

    press(controller, PLAYLIST);
    press(controller, { action: 'stop', channel: 'music' });
    await settle();

    assert.equal(controller.statusTarget.textContent, 'silence');
    assert.equal(named('reel.ogg').length, 0);
});

test('a volume set during a fade holds until its end', (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    press(controller, { action: 'track', channel: 'music', steps: [[{ name: 'Jig', url: 'jig.ogg', volume: 80, fade_in: 200, fade_out: 200 }]] });
    const [audio] = named('jig.ogg');
    assert.equal(audio.volume, 0);

    context.mock.timers.tick(100);
    assert.equal(audio.volume, 0.4);

    controller.mix({ target: { value: '0', dataset: { channel: 'master' } } });
    context.mock.timers.tick(200);
    assert.equal(audio.volume, 0);

    controller.mix({ target: { value: '50', dataset: { channel: 'master' } } });
    assert.equal(audio.volume, 0.4);

    press(controller, { action: 'stop', channel: 'music' });
    context.mock.timers.tick(100);
    assert.equal(audio.volume, 0.2);
    controller.mix({ target: { value: '0', dataset: { channel: 'music' } } });
    assert.equal(audio.volume, 0);
    context.mock.timers.tick(100);
    assert.equal(audio.isPaused, true);
});

test('the volumes change even when the browser cannot keep them', () => {
    const controller = player();
    window.localStorage.setItem = () => {
        throw new Error('QuotaExceededError');
    };

    press(controller, { action: 'effect', channel: 'effects', name: 'Roar', sound: { url: 'roar.ogg', volume: 100 } });
    controller.mix({ target: { value: '30', dataset: { channel: 'effects' } } });

    assert.equal(named('roar.ogg')[0].volume, 0.3);
});

async function lose(source) {
    source.readyState = 0;
    source.emit('error');
    await settle();
}

test('a lost connection is opened anew, later and later', async (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    controller.join();
    await settle();
    assert.equal(controller.joinTarget.hidden, true);
    opened.sources[0].emit('open');
    assert.equal(controller.statusTarget.textContent, 'joined');

    await lose(opened.sources[0]);
    assert.equal(opened.sources[0].readyState, 2);
    assert.equal(controller.statusTarget.textContent, 'offline');

    context.mock.timers.tick(1000);
    await settle();
    assert.equal(opened.sources.length, 2);

    await lose(opened.sources[1]);
    context.mock.timers.tick(1999);
    await settle();
    assert.equal(opened.sources.length, 2);
    context.mock.timers.tick(1);
    await settle();
    assert.equal(opened.sources.length, 3);

    await lose(opened.sources[2]);
    controller.disconnect();
    context.mock.timers.tick(60_000);
    await settle();
    assert.equal(opened.sources.length, 3);
});

test('each connection is given an authorization of its own', async (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    controller.join();
    await settle();
    assert.equal(server.asked, 1);
    assert.equal(server.url, '/soundboard/table:7/subscription');
    assert.equal(opened.sources[0].url, 'https://hub.test/renewed');

    await lose(opened.sources[0]);
    context.mock.timers.tick(1000);
    await settle();
    assert.equal(server.asked, 2);
    assert.equal(opened.sources.length, 2);
});

for (const [who, status, body] of [
    ['removed from the table', 403, {}],
    ['sent to the login', 200, '<html>'],
    ['without a hub', 200, { hub: null }],
]) {
    test(`a listener ${who} is given no other connection`, async (context) => {
        context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
        const controller = player();

        controller.join();
        await settle();
        answers(status, body);
        await lose(opened.sources[0]);
        context.mock.timers.tick(1000);
        await settle();
        context.mock.timers.tick(60_000);
        await settle();

        assert.equal(opened.sources.length, 1);
        assert.equal(server.asked, 2);
        assert.equal(controller.statusTarget.textContent, 'refused');
        assert.equal(controller.joinTarget.hidden, false);
    });
}

test('a server that cannot answer is asked again', async (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    answers(503, {});
    controller.join();
    await settle();
    assert.equal(controller.statusTarget.textContent, 'offline');

    server.answer = () => Promise.reject(new TypeError('Failed to fetch'));
    context.mock.timers.tick(1000);
    await settle();
    assert.equal(server.asked, 2);

    answers(200, { hub: 'https://hub.test/renewed' });
    context.mock.timers.tick(2000);
    await settle();
    assert.equal(opened.sources.length, 1);
    assert.equal(controller.joinTarget.hidden, true);
});

test('a player removed from the page while it is authorized opens nothing', async () => {
    const controller = player();

    controller.join();
    controller.disconnect();
    await settle();

    assert.equal(opened.sources.length, 0);
});

test('a template without the address of the renewal uses the one of the page', async () => {
    const controller = player();
    controller.renewUrlValue = '';

    controller.join();
    await settle();

    assert.equal(server.asked, 0);
    assert.equal(opened.sources[0].url, 'https://hub.test');
});

test('a connection the hub refuses gives the button back', async (context) => {
    context.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const controller = player();

    controller.join();
    await settle();
    opened.sources[0].readyState = 2;
    opened.sources[0].emit('error');
    context.mock.timers.tick(60_000);
    await settle();

    assert.equal(controller.joinTarget.hidden, false);
    assert.equal(controller.statusTarget.textContent, 'refused');
    assert.equal(opened.sources.length, 1);
});
