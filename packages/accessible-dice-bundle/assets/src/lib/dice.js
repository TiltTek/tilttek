/**
 * What the accessible dice controller computes, apart from the page: the expression of a choice, and the sentence a
 * roll of a dice tower is announced with.
 */

export const MAX_MODIFIER = 1000;

/** The most dice an instruction names one by one, as `RollAnnouncer::MOST_NAMED`. */
export const MOST_NAMED = 20;

function whole(value, least, most, fallback) {
    const text = String(value).trim();
    const number = '' === text ? Number.NaN : Math.trunc(Number(text));

    return Number.isNaN(number) ? fallback : Math.min(most, Math.max(least, number));
}

/**
 * How many dice, kept between one and the most a choice rolls.
 */
export function count(value, most) {
    return whole(value, 1, Math.max(1, whole(most, 1, Number.MAX_SAFE_INTEGER, 1)), 1);
}

/**
 * The expression of a choice, as the server writes it: `2d6+1`, `1d{coin}`.
 */
export function expression(dice, notation, modifier, most) {
    const plus = whole(modifier, -MAX_MODIFIER, MAX_MODIFIER, 0);

    return `${count(dice, most)}${notation}${0 === plus ? '' : plus > 0 ? `+${plus}` : String(plus)}`;
}

/**
 * A number with the minus sign a screen reader says as "minus", where a hyphen may be read as a dash or not at all.
 */
function signed(number) {
    return number < 0 ? `\u2212${-number}` : String(number);
}

/**
 * A sentence with its placeholders replaced: `fill('Total %total%', { '%total%': 8 })`. They are replaced in one pass: a
 * name or a text that holds one is said as it is.
 */
export function fill(sentence, parameters) {
    return String(sentence ?? '').replaceAll(/%\w+%/g, (key) =>
        Object.hasOwn(parameters, key) ? String(parameters[key]) : key,
    );
}

/**
 * A roll of a dice tower in the sentence a screen reader announces, from the view the tower's controller gives: every
 * die by its label, a die that did not count said so, or how many there are past `MOST_NAMED`, then the total or what the
 * instruction gave; the roller's name first when the page knows it. A detail that was cut does not tell how many.
 */
export function announcement(view, sentences) {
    const lines = (Array.isArray(view?.results) ? view.results : []).map((result) => {
        const dice = (Array.isArray(result.dice) ? result.dice : []).map((die) =>
            true === die.kept ? String(die.label) : fill(sentences.dropped, { '%die%': die.label }),
        );
        const outcome = Number.isInteger(result.total)
            ? fill(sentences.total, { '%total%': signed(result.total) })
            : 'string' === typeof result.text && '' !== result.text
              ? fill(sentences.gave, { '%text%': result.text })
              : String(sentences.nothing ?? '');
        const expression = String(result.expression ?? '');

        if (true === result.partial) {
            return fill(sentences.partial, { '%expression%': expression, '%outcome%': outcome });
        }

        const many = result.count ?? dice.length;

        if (many > MOST_NAMED) {
            return fill(sentences.many, { '%expression%': expression, '%count%': many, '%outcome%': outcome });
        }

        return 0 === dice.length
            ? fill(sentences.without_dice, { '%expression%': expression, '%outcome%': outcome })
            : fill(sentences.with_dice, {
                  '%expression%': expression,
                  '%dice%': dice.join(', '),
                  '%outcome%': outcome,
              });
    });
    const roll = lines.join(' ');

    return 'string' === typeof view?.name && '' !== view.name
        ? fill(sentences.by, { '%name%': view.name, '%roll%': roll })
        : roll;
}

/**
 * How many dice were rolled, the totals of a group, listed as dice, being left out.
 */
function rolled(sets) {
    return sets
        .filter((set) => true !== set.totals && Array.isArray(set.dice))
        .reduce((sum, set) => sum + set.dice.length, 0);
}

/**
 * The names the tower's view gives to the faces of an instruction, by place; none when it does not list the same dice.
 */
function namesOf(shown, count) {
    const names = Array.isArray(shown?.dice) ? shown.dice.map((die) => die?.label) : [];

    return names.length === count ? names : [];
}

/**
 * The view of an entry the tower pushes, each face of a custom die named by the labels of the page, else by the view of
 * the tower, and each text by those of the page: the roller's name as the tower's view gives it, the expression, the
 * total or what was given, and every die.
 */
export function viewOf(entry, labels = {}, name = null, texts = {}, shown = null) {
    const word = (item) => (Object.hasOwn(texts, item) ? String(texts[item]) : String(item));

    return {
        name,
        results: (Array.isArray(entry?.results) ? entry.results : []).map((result, index) => {
            const dice = [];
            const sets = Array.isArray(result.sets) ? result.sets : [];
            const count = rolled(sets);
            const names = namesOf(shown?.results?.[index], count);
            let place = 0;

            for (const set of sets) {
                const faces = 'string' === typeof set.die && Object.hasOwn(labels, set.die) ? labels[set.die] : {};

                for (const die of Array.isArray(set.dice) ? set.dice : []) {
                    const named = true === set.totals ? null : names[place++];
                    let label = signed(die.value);

                    if ('string' === typeof die.face) {
                        label = Object.hasOwn(faces, die.face) ? faces[die.face] : (named ?? label);
                    }

                    dice.push({ label: String(label), kept: true === die.kept });
                }
            }

            const output = Array.isArray(result.output) ? result.output : [result.output ?? ''];

            return {
                expression: String(result.expression ?? ''),
                total: Number.isInteger(result.total) ? result.total : null,
                text: output.map((item) => (Number.isInteger(item) ? signed(item) : word(item))).join(', '),
                dice,
                count,
                partial: true === result.partial,
            };
        }),
    };
}

/**
 * The sentence of the detail of a tower's event: its entry, its faces and its texts in the words of the page; else its
 * view; else its own text; else nothing.
 */
export function announcementOf(detail, sentences, labels = {}, texts = {}) {
    if (Array.isArray(detail?.entry?.results)) {
        const view = detail.view ?? null;

        return announcement(viewOf(detail.entry, labels, view?.name ?? null, texts, view), sentences);
    }

    if (Array.isArray(detail?.view?.results)) {
        return announcement(detail.view, sentences);
    }

    return 'string' === typeof detail?.text ? detail.text : '';
}
