import { test } from 'node:test';
import assert from 'node:assert/strict';
import Remote from '../../assets/src/remote_controller.js';

function form(field) {
    return { action: '/soundboard/table:7/remote', querySelector: (selector) => (selector.startsWith('input') ? field : null) };
}

async function headersOf(field) {
    const remote = new Remote();
    Object.assign(remote, { hasStatusTarget: false, sentValue: {}, failedValue: '' });
    let sent;
    globalThis.FormData = class {};
    globalThis.fetch = async (url, options) => {
        sent = options.headers;

        return { ok: true, json: async () => ({ cue: { action: 'stop' } }) };
    };
    await remote.press({ preventDefault: () => {}, currentTarget: form(field) });

    return sent;
}

test('the token the csrf-protection script drew is also sent as a header', async () => {
    const field = { value: 'drawn-token', getAttribute: (name) => ('data-csrf-protection-cookie-value' === name ? 'csrf-token' : null) };

    assert.deepEqual(await headersOf(field), { Accept: 'application/json', 'csrf-token': 'drawn-token' });
});

test('without that script, no header is added', async () => {
    assert.deepEqual(await headersOf({ value: 'csrf-token', getAttribute: () => null }), { Accept: 'application/json' });
    assert.deepEqual(await headersOf(null), { Accept: 'application/json' });
});
