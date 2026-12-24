import { test } from 'node:test';
import assert from 'node:assert/strict';
import { Announcer } from '../../assets/src/lib/announcer.js';

test('signals received together are announced together', (t) => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const written = [];
    const announcer = new Announcer((text) => written.push(text));

    announcer.say('Pause');
    announcer.say('X-card');
    announcer.say('Pause');
    announcer.say('');
    assert.deepEqual(written, ['']);

    t.mock.timers.tick(50);
    assert.deepEqual(written, ['', 'Pause (2), X-card']);
});

test('words said while others are read wait, after the region was emptied', (t) => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const written = [];
    const announcer = new Announcer((text) => written.push(text));

    announcer.say('Pause');
    t.mock.timers.tick(50);
    announcer.say('Pause');
    t.mock.timers.tick(999);
    assert.deepEqual(written, ['', 'Pause']);
    t.mock.timers.tick(1);
    assert.deepEqual(written, ['', 'Pause', '']);
    t.mock.timers.tick(50);
    assert.deepEqual(written, ['', 'Pause', '', 'Pause']);
    t.mock.timers.tick(5000);
    assert.equal(written.length, 4);
});

test('a state is said once, and nothing is once stopped', (t) => {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const written = [];
    const announcer = new Announcer((text) => written.push(text));

    announcer.sayOnce('Offline');
    announcer.sayOnce('Offline');
    t.mock.timers.tick(50);
    assert.deepEqual(written, ['', 'Offline']);

    announcer.say('Pause');
    announcer.stop();
    t.mock.timers.tick(5000);
    assert.deepEqual(written, ['', 'Offline']);
});
