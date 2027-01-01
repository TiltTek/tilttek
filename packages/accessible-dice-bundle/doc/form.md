# The form

```twig
{{ accessible_dice(path('table_roll', {table: table.id}), token: {name: '_token', value: csrf_token('roll')}, result: result, name: app.user.displayName) }}
```

`accessible_dice(action, field, token, result, name, politeness, id, locale, texts)` draws the form:

| Argument | Default | What it sets |
|---|---|---|
| `action` | | Where the form is sent, by `POST` |
| `field` | `dice` | The name the choice is sent under |
| `token` | `null` | A hidden field the application checks, such as its CSRF token: `{name, value}` |
| `result` | `null` | The roll the form was answered with, a `PoolResult`, announced when the page loads |
| `name` | `null` | The roller's name, said before that roll |
| `politeness` | the configuration | `polite` or `assertive` |
| `id` | `null` | What the identifiers of the form start with: a letter, then up to 63 letters, digits, `_` or `-`; when null, `tilttek-accessible-dice-` and a random suffix, so that each form drawn has its own |
| `locale` | the request's | The language of the whole form, written in its `lang`; it needs its own translation file, or the words are those of the fallback language |
| `texts` | `[]` | The words of the lists to translate in a live roll |

## The choice sent

The form sends the choice, not an expression: `dice[die]` — `d6`, or the name of a custom die —, `dice[count]` and
`dice[modifier]`. The server builds the expression from it, so that the form rolls the same with or without its
script, and nothing else can be rolled through it:

```php
use Tilttek\AccessibleDiceBundle\Application\AccessibleDice;
use Tilttek\AccessibleDiceBundle\Application\Exception\InvalidChoice;
use Tilttek\DiceBundle\Application\DiceRolls;

public function roll(Request $request, AccessibleDice $dice, DiceRolls $rolls): Response
{
    try {
        $result = $rolls->roll($dice->expression($request->request->all('dice')));
    } catch (InvalidChoice) {
        throw new BadRequestHttpException();
    }

    return $this->render('roll.html.twig', ['result' => $result]);
}
```

`expression()` accepts a die the configuration offers, a count from 1 to the dice limit and a modifier from -1000 to
1000, as whole numbers or their text, and raises `InvalidChoice` for anything else. An empty modifier is zero. A text is
read as a number field writes it: `02`, `2.0` and `1e1` are whole numbers, `1.5` is not. With a dice tower, roll it in
the table's tower instead: `$tower->roll($table, $dice->expression(...), $member)`.

## Announcing the result

The sentence names every die — a face of a custom die by its label —, says a die that did not count, then the total
or what the roll gave: `Aelis rolled. 2d6+1: 4, 3. Total 8.` The form announces the `result` it is given;
`accessible_dice_announcement(result, name)` gives the same sentence elsewhere, and `RollAnnouncer` in PHP. A
negative number takes the minus sign, U+2212, as on one line.

Past 20 dice, an instruction gives how many there are in place of each: `100d6: 100 dice. Total 350.` Faces without a
value make no total: what they gave is still said, once. A live roll whose detail the tower cut says its total, then
that its dice are too many to list.

## The roll on one line

`accessible_dice_line(result, locale = null)`, or `RollAnnouncer::line()` in PHP, writes a roll on one line of text
that reads the same on the page and through a screen reader: the dice, the modifier added to them and the total, both
with their sign.

```text
2d6+3: 4, 5, modifier +3, total 12.
1d4-4: 4, modifier −4, total 0.
1d4-5: 2, modifier −5, total −3.
```

A negative number takes the minus sign, U+2212, which screen readers say as "minus", where a hyphen may be read as a
dash or not at all; a total of zero is written `0`, without a sign. The modifier is the sum of the constants added to or
taken from the expression at its top, `2d6+1-3` giving `−2`; a product or a division is no modifier, and an expression
without constants has none. An instruction that gives no total — a text, a list, custom faces without values — keeps
the sentence of the announcement.

## The faces of a custom die

```twig
{% for face in accessible_dice_faces('coin') %}
    <p>{{ face.description }}</p> {# Heads: a circle, worth 1 #}
{% endfor %}
```

## With a dice tower

The controller listens to `tilttek--dice-tower-bundle--tower:drop` on the window: each roll of a dice tower on the same
page is announced in the form's live region, its faces named by the labels of the form, its roller by the name the
tower's page gives. Draw the tower with `announce: false`, so that each roll is announced once:

```twig
{{ dice_tower(table, names, announce: false) }}
{{ accessible_dice(path('table_roll', {table: table.id})) }}
```

The labels of the faces are translated in a live roll without being named. The words of a list, `2L[coin,gem]`, are not
known in advance: name them, `texts: ['coin', 'gem']`. A word not named stays as written until the page is loaded again.
