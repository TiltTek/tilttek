import { test } from 'node:test';
import assert from 'node:assert/strict';
import { CHANNELS, cueLabel, gain, gapMilliseconds, isCue, percent, readMixer } from '../../assets/src/lib/cues.js';

test('only a cue of a known action on a known channel is a cue', () => {
    assert.equal(isCue({ action: 'effect', channel: 'effects' }), true);
    assert.equal(isCue({ action: 'stop', channel: null }), true);
    assert.equal(isCue({ action: 'stop', channel: 'master' }), false);
    assert.equal(isCue({ action: 'roll', channel: 'music' }), false);
    assert.equal(isCue({ action: 'effect', channel: 'voice' }), false);
    assert.equal(isCue({ action: 'effect' }), false);
    assert.equal(isCue(null), false);
    assert.equal(isCue('effect'), false);
});

test('a percent is a whole number from 0 to 100, 100 when it is not a number', () => {
    assert.equal(percent(55.4), 55);
    assert.equal(percent('40'), 40);
    assert.equal(percent(-3), 0);
    assert.equal(percent(250), 100);
    assert.equal(percent('loud'), 100);
    assert.equal(percent(undefined), 100);
});

test('the volumes kept by the browser, every channel at 100 otherwise', () => {
    assert.deepEqual(readMixer(null), { master: 100, music: 100, ambience: 100, effects: 100 });
    assert.deepEqual(readMixer('{"music": 30, "effects": 150, "voice": 2}'), { master: 100, music: 30, ambience: 100, effects: 100 });
    assert.deepEqual(readMixer('not json'), { master: 100, music: 100, ambience: 100, effects: 100 });
    assert.deepEqual(readMixer('null'), { master: 100, music: 100, ambience: 100, effects: 100 });
    assert.deepEqual(CHANNELS, ['master', 'music', 'ambience', 'effects']);
});

test('a sound is heard through its channel, then through the master', () => {
    const mixer = { master: 50, music: 50, ambience: 100, effects: 0 };

    assert.equal(gain(mixer, 'music', 100), 0.25);
    assert.equal(gain(mixer, 'ambience', 80), 0.4);
    assert.equal(gain(mixer, 'effects', 100), 0);
});

test('the gap of a layer is a whole number of seconds between its bounds', () => {
    assert.equal(gapMilliseconds(20, 90, () => 0), 20_000);
    assert.equal(gapMilliseconds(20, 90, () => 0.999_999), 90_000);
    assert.equal(gapMilliseconds(5, 5, () => 0.5), 5_000);
    assert.equal(gapMilliseconds(0, 0, () => 0.5), 1_000);
    assert.equal(gapMilliseconds(9, 3, () => 0.5), 9_000);
});

test('a cue is announced by its name, its first track or a placeholder', () => {
    assert.equal(cueLabel({ action: 'effect', name: 'Dragon roars' }, 'Hidden'), 'Dragon roars');
    assert.equal(cueLabel({ action: 'effect', name: null }, 'Hidden'), 'Hidden');
    assert.equal(cueLabel({ action: 'playlist', name: 'Tavern', steps: [] }, 'Hidden'), 'Tavern');
    assert.equal(cueLabel({ action: 'track', steps: [[{ name: 'Jig' }]] }, 'Hidden'), 'Jig');
    assert.equal(cueLabel({ action: 'track', steps: [[{ name: null }]] }, 'Hidden'), 'Hidden');
    assert.equal(cueLabel({ action: 'track' }, 'Hidden'), 'Hidden');
    assert.equal(cueLabel({ action: 'stop', channel: null }, 'Hidden'), null);
});
