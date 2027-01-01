import { beforeEach, mock, test } from 'node:test';
import assert from 'node:assert/strict';
import { Announcer } from '../../assets/src/lib/announcer.js';

let written;
let announcer;

beforeEach(() => {
    mock.timers.reset();
    mock.timers.enable({ apis: ['setTimeout'] });
    written = [];
    announcer = new Announcer(
        (text) => written.push(text),
        () => 100,
    );
});

test('the sentences that come together are written once, in order', () => {
    ['One.', 'Two.', 'Three.', 'Four.'].forEach((text) => announcer.say(text));
    assert.deepEqual(written, ['']);
    mock.timers.tick(99);
    assert.deepEqual(written, ['']);
    mock.timers.tick(1);
    assert.deepEqual(written, ['', 'One. Two. Three. Four.']);
});

test('a sentence does not put off the writing of those before it', () => {
    announcer.say('One.');
    mock.timers.tick(20);
    announcer.say('Two.');
    mock.timers.tick(80);
    assert.deepEqual(written, ['', 'One. Two.']);
    mock.timers.tick(150);
    announcer.say('Three.');
    mock.timers.tick(100);
    assert.deepEqual(written, ['', 'One. Two.', '', 'Three.']);
});

test('the same sentence twice is written twice', () => {
    announcer.say('One.');
    announcer.say('One.');
    mock.timers.tick(100);
    announcer.say('One.');
    mock.timers.tick(100);
    assert.deepEqual(written, ['', 'One. One.', '', 'One.']);
});

test('what waits is written at once, and only once', () => {
    announcer.flush();
    assert.deepEqual(written, []);
    announcer.say('One.');
    announcer.flush();
    mock.timers.tick(500);
    assert.deepEqual(written, ['', 'One.']);
});
