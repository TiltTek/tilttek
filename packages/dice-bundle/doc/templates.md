# Templates

| Twig | Gives |
|---|---|
| `expression\|dice_notation(locale)` | The expression in the notation of a language; an invalid one as it is |
| `expression\|dice_dialect('roll20')` | The commands of a table's dialect, or null when the dialect cannot write it |
| `dice_roll(expression, locale)` | A `PoolResult` |
| `dice_roll_detail(result, member, locale, viewer)` | The detail of a roll, as HTML |
| `dice_text(message)` | A word of the detail, through the translator |

## The detail of a roll

`dice_roll_detail()` renders `@TilttekDice/roll_detail.html.twig`: for each instruction, its notation, its total in an
`<output>`, the text or the list it gave in an `<output class="tilttek-dice-text">` — each text translated in the
configured domain, as a translation key, and escaped as any text —, the faces counted for custom dice — `2 × Star` —,
and each set of dice as a list with every die: the sets inside functions, branches and groups, the dice of a count or
sides rolled first, lists of values and the dice judged again by `@` included.

Each die shows its face as text: the number, or the label of a custom face. A face with a shape shows the shape
(`tilttek-dice-shape tilttek-dice-shape-star`, hidden from screen readers) next to its label, and its colour in the CSS
variable `--tilttek-dice-face-color`: never the colour alone. The states of a die are words, in parentheses, as well as
classes:

| Class | Word |
|---|---|
| `is-dropped` | dropped |
| `is-rerolled` | rerolled |
| `is-exploded` | exploded |
| `is-success`, `is-failure` | success, failure |
| `is-from-reroll`, `is-from-explosion` | — |

With a member, each set carries the appearance of their dice. The fourth argument, `'high-contrast'` or `'standard'`, is
the viewer's accessibility — a setting of theirs, or what the page read from `prefers-contrast: more` or
`forced-colors: active` —, passed to the appearance; any other text, or none, is no preference:

```twig
{{ dice_roll_detail(roll, member, app.request.locale, 'high-contrast') }}
```

| Hook | Holds |
|---|---|
| `data-dice-appearance` | The name of the set |
| `data-dice-material` | The material, when there is one |
| `data-dice-texture` | The texture key, when there is one: the application's stylesheet maps it to a picture |
| `--tilttek-dice-color` | The colour of the dice, when there is one |
| `--tilttek-dice-ink` | The colour of the numbers: the ink of the appearance, or, on a coloured die without one, black or white, whichever contrasts more with the colour — at least 4.5:1 |

```css
.tilttek-dice-set[data-dice-appearance] .tilttek-dice-die {
    background: var(--tilttek-dice-color, Canvas);
    color: var(--tilttek-dice-ink, CanvasText);
}
.tilttek-dice-set[data-dice-texture="dice/marble"] .tilttek-dice-die { background-image: url(/images/dice/marble.webp); }
```

The bundle ships no stylesheet; the classes are hooks for the application's. A texture drawn under the numbers keeps
them readable only when its colours stay close to `--tilttek-dice-color`.

The words — `dropped`, `rerolled`, `exploded`, `success`, `failure` — and the faces' labels are translated in the
configured domain when the translator is installed; untranslated, they show as written.

The template escapes its texts for HTML itself, inside an `autoescape 'html'` block, even where the application turns
autoescaping off: `dice_roll_detail()` says its output is safe HTML, and the texts of a roll come from what members
type. Override the template as any bundle's, in `templates/bundles/TilttekDiceBundle/roll_detail.html.twig`, and keep
that block.

## The proof page

One page proves a roll of `tilttek/dice`, a hidden roll of `tilttek/secret-rolls` and a draw of `tilttek/loot-tables`
the same way, so that a player learns to read it once. The application verifies with the library's own verifier, then
builds the `Proof` from what the library publishes:

```php
use Tilttek\DiceBundle\Application\Proof;

$proof = Proof::ofRoll($roll->toArray(), $dice->verify(/* … */));                         // tilttek/dice
$proof = Proof::ofSecretRoll($opening, $commitment, $verifier->verifyPublished($opening, $commitment)); // tilttek/secret-rolls
$proof = Proof::ofLootDraw($draw->proof(), $drawer->verify($box, $draw->proof()));        // tilttek/loot-tables
```

```twig
{{ dice_proof(proof) }}
```

The page, `@TilttekDice/proof.html.twig`, shows the verdict in words with `role="status"`, the expression, what was
published before the roll (the commitments), what the reveal published (seed, client seed, nonce, rounding, and the
scene and position of a hidden roll and whether it was a decoy, or the box and its fingerprint of a draw), the outcome,
and how to compute the proof again without trusting the page. Its words — the verdict, the titles, the labels and the
recipe — go through the translator in the configured domain; the values, the instructions rolled and the tables drawn
are data and stay as they are. Like the detail of a roll, the page escapes its texts itself.
