import { test } from 'node:test';
import assert from 'node:assert/strict';
import { MAX_MODIFIER, MOST_NAMED, announcement, announcementOf, count, expression, fill, viewOf } from '../../assets/src/lib/dice.js';

const sentences = {
    with_dice: '%expression%: %dice%. %outcome%.',
    without_dice: '%expression%: %outcome%.',
    many: '%expression%: %count% dice. %outcome%.',
    partial: '%expression%: %outcome%. Too many dice to list.',
    total: 'Total %total%',
    gave: 'Result: %text%',
    nothing: 'No result',
    dropped: '%die% not counted',
    by: '%name% rolled. %roll%',
};

test('how many dice, between one and the most', () => {
    assert.equal(count('3', 10), 3);
    assert.equal(count('0', 10), 1);
    assert.equal(count('-4', 10), 1);
    assert.equal(count('11', 10), 10);
    assert.equal(count('two', 10), 1);
    assert.equal(count('7', ''), 1);
    assert.equal(count('7', '0'), 1);
    assert.equal(count(2.9, 10), 2);
});

test('the expression of a choice, as the server writes it', () => {
    assert.equal(expression('2', 'd6', '1', 100), '2d6+1');
    assert.equal(expression('3', 'd8', '-2', 100), '3d8-2');
    assert.equal(expression('1', 'd{coin}', '0', 100), '1d{coin}');
    assert.equal(expression('', 'd20', '', 100), '1d20');
    assert.equal(expression('500', 'd4', '5000', 100), `100d4+${MAX_MODIFIER}`);
    assert.equal(expression('1', 'd4', '-5000', 100), `1d4-${MAX_MODIFIER}`);
    assert.equal(MAX_MODIFIER, 1000);
    assert.equal(expression('1e1', 'd4', '1', 100), '10d4+1');
    assert.equal(expression('02', 'd4', '-03', 100), '2d4-3');
    assert.equal(expression(' ', 'd4', '2.0', 100), '1d4+2');
});

test('a sentence with its placeholders replaced', () => {
    assert.equal(fill('Total %total%', { '%total%': 8 }), 'Total 8');
    assert.equal(fill('%a% and %a%, %b%', { '%a%': 'x' }), 'x and x, %b%');
    assert.equal(fill('%name% rolled. %roll%', { '%name%': '%roll%', '%roll%': '$& 8' }), '%roll% rolled. $& 8');
    assert.equal(fill(undefined, { '%a%': 'x' }), '');
});

test('a roll of a tower in one sentence', () => {
    const view = {
        name: 'Aelis',
        results: [
            { expression: '2d6kh1', total: 4, text: null, dice: [{ label: '4', kept: true }, { label: '2', kept: false }] },
            { expression: '1d{coin}', total: null, text: 'heads', dice: [{ label: 'Heads', kept: true }] },
            { expression: '7', total: 7, text: null, dice: [] },
            { expression: '[]', total: null, text: '', dice: 'none' },
            { total: 'x', text: null },
        ],
    };

    assert.equal(
        announcement(view, sentences),
        'Aelis rolled. 2d6kh1: 4, 2 not counted. Total 4. 1d{coin}: Heads. Result: heads. 7: Total 7. []: No result. : No result.',
    );
    assert.equal(announcement({ ...view, name: '' }, sentences).startsWith('2d6kh1'), true);
    assert.equal(announcement({ name: null, results: [] }, sentences), '');
    assert.equal(announcement(null, sentences), '');
    assert.equal(announcement({ results: [{ expression: '1', total: null, text: null, dice: [] }] }, {}), '');
});

test('an entry the tower pushes, its faces named by the labels of the page', () => {
    const entry = {
        position: 3,
        results: [
            {
                expression: '2d{coin}',
                total: 1,
                output: 1,
                sets: [{ die: 'coin', dice: [{ value: 1, face: 'heads', kept: true }, { value: 0, face: 'joker', kept: 'yes' }] }],
            },
            { expression: '1L[a,b]', total: null, output: ['a', 2], sets: 'none' },
            { output: null, sets: [{ die: 7, dice: [{ value: 5, face: 'heads' }] }, { die: 'coin', dice: 'none' }] },
        ],
    };
    const labels = { coin: { heads: 'Pile' } };

    assert.deepEqual(viewOf(entry, labels, 'Brom'), {
        name: 'Brom',
        results: [
            { expression: '2d{coin}', total: 1, text: '1', dice: [{ label: 'Pile', kept: true }, { label: '0', kept: false }], count: 2, partial: false },
            { expression: '1L[a,b]', total: null, text: 'a, 2', dice: [], count: 0, partial: false },
            { expression: '', total: null, text: '', dice: [{ label: '5', kept: false }], count: 1, partial: false },
        ],
    });
    assert.deepEqual(viewOf(null), { name: null, results: [] });
    assert.equal(
        announcementOf({ entry, view: { name: 'Brom' } }, sentences, labels),
        'Brom rolled. 2d{coin}: Pile, 0 not counted. Total 1. 1L[a,b]: Result: a, 2. : 5 not counted. No result.',
    );
});

test('a negative number takes the minus sign, and a text its own', () => {
    const dice = [{ value: -1, kept: true }, { value: -1, kept: false }, { value: 0, kept: true }];
    const entry = { results: [{ expression: '3dF-1', total: -3, sets: [{ dice }] }, { expression: '3L[a,-2]', output: ['a', -2, '-3'] }] };

    assert.equal(
        announcementOf({ entry }, sentences),
        '3dF-1: \u22121, \u22121 not counted, 0. Total \u22123. 3L[a,-2]: Result: a, \u22122, -3.',
    );
    assert.equal(announcementOf({ view: { results: [{ expression: '1-1', total: 0 }] } }, sentences), '1-1: Total 0.');
});

test('a text a roll gives is said in the words of the page, a number and an unknown text as they are', () => {
    const texts = { 'gem.ruby': 'Rubis', 7: 'sept' };
    const said = (output) => viewOf({ results: [{ output }] }, {}, null, texts).results[0].text;

    assert.equal(said(['gem.ruby', 'Void', 7]), 'Rubis, Void, 7');
    assert.equal(said('gem.ruby'), 'Rubis');
    assert.equal(said(['toString', 'constructor']), 'toString, constructor');
    assert.equal(
        announcementOf({ entry: { results: [{ expression: '1d{gem}', output: ['gem.ruby'] }] } }, sentences, {}, texts),
        '1d{gem}: Result: Rubis.',
    );
});

test('a face the page does not name takes its name from the view of the tower', () => {
    const star = { die: 'sky', dice: [{ value: 0, face: 'star', kept: true }, { value: 2, face: null, kept: true }] };
    const coin = { die: 'coin', dice: [{ value: 1, face: 'heads', kept: true }] };
    const said = (sets, dice) =>
        viewOf({ results: [{ sets }] }, { coin: { heads: 'Pile' } }, null, {}, { results: [{ dice }] }).results[0].dice.map(
            (die) => die.label,
        );
    const names = [{ label: 'Étoile' }, { label: 'two' }, { label: 'Heads' }];

    assert.deepEqual(said([star, coin], names), ['Étoile', '2', 'Pile']);
    assert.deepEqual(said([{ totals: true, dice: [{ value: 3, face: null }] }, star, coin], names), ['3', 'Étoile', '2', 'Pile']);
    assert.deepEqual(said([star, coin], names.slice(1)), ['0', '2', 'Pile']);
    assert.deepEqual(said([star], [null, {}]), ['0', '2']);
    assert.deepEqual(said([star], 'none'), ['0', '2']);
});

test('of many dice, how many and the total', () => {
    const roll = (number, extra = {}) => ({ expression: `${number}d1`, total: number, sets: [{ dice: Array(number).fill({ value: 1, kept: true }) }], ...extra });
    const said = (...results) => announcementOf({ entry: { results } }, sentences);

    assert.equal(MOST_NAMED, 20);
    assert.equal(said(roll(20)), `20d1: ${Array(20).fill('1').join(', ')}. Total 20.`);
    assert.equal(said(roll(21), roll(1)), '21d1: 21 dice. Total 21. 1d1: 1. Total 1.');
    assert.equal(said(roll(500, { expression: '501d1', total: 501, partial: true })), '501d1: Total 501. Too many dice to list.');

    const group = roll(20);
    group.sets.push({ totals: true, dice: [{ value: 20, kept: true }] });
    assert.equal(said(group).startsWith('20d1: 1, 1, '), true);

    const view = { results: [{ expression: '21d1', total: 21, dice: Array(21).fill({ label: '1', kept: true }) }] };
    assert.equal(announcementOf({ view }, sentences), '21d1: 21 dice. Total 21.');
});

test('the detail of a tower event: its entry, else its view, else its text', () => {
    const view = { name: null, results: [{ expression: '1d4', total: 3, text: null, dice: [{ label: '3', kept: true }] }] };

    assert.equal(announcementOf({ entry: { results: [] }, view }, sentences), '');
    assert.equal(announcementOf({ view }, sentences), '1d4: 3. Total 3.');
    assert.equal(announcementOf({ view: {}, text: 'Aelis: 1d4 = 3' }, sentences), 'Aelis: 1d4 = 3');
    assert.equal(announcementOf({ text: 4 }, sentences), '');
    assert.equal(announcementOf(undefined, sentences), '');
    assert.equal(announcementOf({ entry: { results: [{ expression: '1', total: 1, output: 1 }] } }, sentences), '1: Total 1.');
});
