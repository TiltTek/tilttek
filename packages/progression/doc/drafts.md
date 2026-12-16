# Drafts and trial characters

A character's experience is never spent: what it buys with it — skills, spells, traits — is a build that costs part of
it. Before the game master applies a new build, the player tries it in a draft, without touching the character; several
drafts are alternatives over the same experience, each saved at its next version; a trial character tries the rules
from nothing, on a budget of its own, and is never applied.

```php
use Tilttek\Progression\Build\Build;
use Tilttek\Progression\Build\Catalog;
use Tilttek\Progression\Build\Drafts;
use Tilttek\Progression\Build\Purchase;

$catalog = Catalog::of(
    'larp',
    false,                                         // the game does not refund
    new Purchase('herbs', 2),
    new Purchase('sword', 3, maxRanks: 3),
    new Purchase('healing', 5, 2, ['herbs']),
);

$experience = $progression->standing($aldric, 'larp')->lifetime;

$drafts = Drafts::of($catalog, $aldric)
    ->save('fighter', 'Fighter', Build::of(['sword' => 2, 'herbs' => 1]), $now)
    ->save('healer', 'Healer', Build::of(['herbs' => 1, 'healing' => 2]), $now)
    ->save('trial', 'Try a duelist', Build::of(['sword' => 3]), $now, trialBudget: 15);

$drafts->problems('healer', $experience);          // list<Problem>: none when it holds together
$drafts = $drafts->apply('fighter', $experience, $gameMaster, $now);
$drafts->applied;                                  // the character's build now
$drafts->unspent($experience);                     // the experience it leaves free
```

## The catalog

A `Purchase` has a name, a cost per rank from 0 to 1 000 000, 1 to 100 ranks, and up to 20 purchases it requires,
each once. A `Catalog` holds 1 to 500 purchases of a track, each named once; a purchase requires only purchases
declared before it, so that no requirement loops. A game that refunds lets a draft drop ranks the applied build holds.

## Drafts

`save()` keeps a draft by its name, at version 1, then at the next version each time the same name is saved again; a
character has 10 drafts at most, and a label is one line of 1 to 200 characters. `discard()` removes one; `draft()`,
`drafts()` and `has()` read them.

`problems()` checks a draft against the catalog and the experience, and names each `Problem` with its `Flaw`:

| Flaw | When |
|---|---|
| `Unknown` | The catalog has no such purchase. |
| `TooManyRanks` | More ranks than the purchase has. |
| `Unmet` | A purchase without one it requires. |
| `Refund` | Fewer ranks than the applied build holds, in a game that does not refund. |
| `OverBudget` | The build costs more than the experience, or than the budget of a trial character. |

## Applying a draft

`apply()` is the game master's: the draft must hold together, or `DraftRefused` carries its problems; a trial character
is never applied. The build becomes the character's, the `Application` keeps which draft, at which version, by whom
and when, and the draft is gone; the other drafts stay, to be checked against the new build.

## Trial characters

A draft saved with a `trialBudget`, from 0 to 1 000 000 000, spends that budget rather than the experience, starts
from nothing rather than from the applied build, and is never applied: it lets a player or a writer try the rules of
the game.

## Keeping them

`DraftsCodec` writes the drafts as plain values for a JSON column, and reads them back with the catalog and the
subject the game gives, so that a stored form never changes what a purchase costs. Ranks without an application, a
draft twice or a version below 1 are refused.
