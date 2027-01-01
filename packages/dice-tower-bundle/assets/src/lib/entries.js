/**
 * What the tower's controller does with the entries, apart from the page: their order, their words, and the address
 * of those missed.
 */

/**
 * The address of the entries after a position.
 */
export function entriesUrl(url, after) {
    return `${url}${url.includes('?') ? '&' : '?'}after=${encodeURIComponent(String(after))}`;
}

/**
 * Whether a value has the shape of an entry the tower pushes.
 */
export function isEntry(entry) {
    return (
        null !== entry &&
        'object' === typeof entry &&
        Number.isInteger(entry.position) &&
        entry.position > 0 &&
        Array.isArray(entry.results)
    );
}

/**
 * Whether a message of the hub says the table's topic was renewed: the viewer subscribes again, if still allowed.
 */
export function isRenewal(message) {
    return null !== message && 'object' === typeof message && true === message.renewed;
}

/**
 * The entries after a position, each once, in the order of the tower.
 */
export function newer(entries, last) {
    const seen = new Set();

    return entries
        .filter((entry) => isEntry(entry) && entry.position > last)
        .filter((entry) => {
            if (seen.has(entry.position)) {
                return false;
            }

            seen.add(entry.position);

            return true;
        })
        .sort((a, b) => a.position - b.position);
}

function text(output, texts) {
    const words = (Array.isArray(output) ? output : [output])
        .map((item) => String('string' === typeof item && Object.hasOwn(texts, item) ? texts[item] : item))
        .join(', ');

    return '' === words ? null : words;
}

/**
 * The dice of an instruction, as `TowerView` gives them: `dice` holds them all, `groups` those of each expression of a
 * group, `{4d6, 3d8}kh1`, with its number, its total and whether it counted, and `loose` those rolled outside the
 * groups. The dice of a total left out do not count.
 */
function diceOf(sets, faces) {
    const dice = [];
    const groups = [];
    const loose = [];
    // For each set of totals, by place: the group shown it belongs to, and whether it counts.
    const places = new Map();

    sets.forEach((set, rank) => {
        const place = places.get(set.group)?.[set.place] ?? { group: null, kept: true };
        const labels = 'string' === typeof set.die && Object.hasOwn(faces, set.die) ? faces[set.die] : {};
        const read = Array.isArray(set.dice) ? set.dice : [];

        if (true === set.totals) {
            places.set(
                rank,
                read.map((die) => {
                    const kept = place.kept && true === die.kept;

                    // A group inside another one pours its dice in the expression that holds it.
                    if (null !== place.group) {
                        return { group: place.group, kept };
                    }

                    const group = { number: groups.length + 1, total: die.value, kept, dice: [] };
                    groups.push(group);

                    return { group, kept };
                }),
            );

            return;
        }

        for (const die of read) {
            const face = 'string' === typeof die.face && Object.hasOwn(labels, die.face) ? labels[die.face] : null;
            const shown = {
                label: null === face ? String(die.value) : String(face),
                kept: place.kept && true === die.kept,
            };
            dice.push(shown);
            (place.group?.dice ?? loose).push(shown);
        }
    });

    return { dice, groups, loose: 0 === groups.length ? [] : loose };
}

/**
 * What the overlay shows of an entry, as its template does: the roller's name when the page knows it, and for each
 * instruction its expression, its total or what it gave, in the words of the page, and every die by the label of its
 * face or its value, by group; an instruction that gave nothing has no text.
 */
export function entryView(entry, faces = {}, names = {}, texts = {}) {
    const roller = 'string' === typeof entry.roller ? entry.roller : null;

    return {
        position: entry.position,
        roller,
        name: null !== roller && Object.hasOwn(names, roller) ? String(names[roller]) : null,
        results: entry.results.map((result) => {
            const total = Number.isInteger(result.total) ? result.total : null;

            return {
                expression: String(result.expression ?? ''),
                total,
                text: null !== total || Number.isInteger(result.output) ? null : text(result.output ?? '', texts),
                ...diceOf(Array.isArray(result.sets) ? result.sets : [], faces),
                partial: true === result.partial,
            };
        }),
    };
}

/**
 * The words that name a group and its total: "group 1: 14".
 */
export function groupText(group, words) {
    return words.replaceAll('%number%', String(group.number)).replaceAll('%total%', String(group.total));
}

function diceText(dice, dropped) {
    return dice.map((die) => (die.kept || null === dropped ? die.label : `${die.label} (${dropped})`)).join(', ');
}

/**
 * An entry in one sentence: "Aelis: 2d6+1 = 8 (4, 3)", a die or a group that did not count followed by its word.
 */
export function entryText(
    view,
    dropped,
    { partial = 'some dice are not listed', group = 'group %number%: %total%' } = {},
) {
    const results = view.results.map((result) => {
        const outcome = null !== result.total ? ` = ${result.total}` : null !== result.text ? ` : ${result.text}` : '';
        const parts = result.groups.map((one) => {
            const dice = diceText(one.dice, one.kept ? dropped : null);

            return `${groupText(one, group)}${'' === dice ? '' : ` [${dice}]`}${one.kept ? '' : ` (${dropped})`}`;
        });
        const others = diceText(0 === parts.length ? result.dice : result.loose, dropped);
        const dice = ('' === others ? parts : [...parts, others]).join('; ');

        return `${result.expression}${outcome}${'' === dice ? '' : ` (${dice})`}${result.partial ? ` (${partial})` : ''}`;
    });

    return `${null === view.name ? '' : `${view.name}: `}${results.join('; ')}`;
}
