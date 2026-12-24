import { test } from 'node:test';
import assert from 'node:assert/strict';
import { pollDelay, readSubscription, renewalDelay, renewalRequest } from '../../assets/src/lib/subscription.js';

test('a renewed subscription is read from the answer of the server', () => {
    assert.deepEqual(readSubscription({ hub: 'https://hub.test/.well-known/mercure?match=a', renew_in: 300 }), {
        hub: 'https://hub.test/.well-known/mercure?match=a',
        renewIn: 300,
    });
    assert.deepEqual(readSubscription({ hub: 'h', renew_in: 1 }), { hub: 'h', renewIn: 1 });
});

test('anything else is no subscription', () => {
    for (const body of [null, 'h', [], {}, { hub: null, renew_in: 300 }, { hub: '', renew_in: 300 }, { hub: 'h' }, { hub: 'h', renew_in: '300' }, { hub: 'h', renew_in: 1.5 }, { hub: 'h', renew_in: 0 }]) {
        assert.equal(readSubscription(body), null, JSON.stringify(body));
    }
});

test('a subscription is renewed by a post that carries the token of the page', () => {
    const { method, body, headers, credentials } = renewalRequest('t+k&n');

    assert.deepEqual([method, body.toString(), headers, credentials], ['POST', '_token=t%2Bk%26n', { Accept: 'application/json' }, 'same-origin']);
});

test('a subscription is renewed one second past its end', () => {
    assert.equal(renewalDelay(300), 301000);
    assert.equal(renewalDelay(1), 2000);
    assert.equal(renewalDelay(0), null);
    assert.equal(renewalDelay(-5), null);
    assert.equal(renewalDelay(Number.NaN), null);
});

test('the feed is read again at the interval of the screen, or never', () => {
    assert.equal(pollDelay(30), 30_000);
    assert.equal(pollDelay(0), null);
    assert.equal(pollDelay(Number.NaN), null);
});
