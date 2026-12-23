# Situations and advice

## Tips

A `Tip` is one piece of advice, short enough to read at the table:

| Part | Shape |
|---|---|
| `id` | A slug — lowercase letters and digits joined by single hyphens — of 64 bytes at most, unique in its book. |
| `title` | One line of UTF-8, 255 bytes at most. |
| `advice` | Plain UTF-8 text, 4 096 bytes at most; the application escapes it like any other text when it renders it. |
| `tags` | The situations it answers: at least one slug; a repeated tag counts once. |
| `moments` | The moments of the session it fits; none means any moment. |
| `sources` | The works it draws on: a title, an author and, at most, an http or https link. |

## Situations and moments

A tag names a situation. `Tag` holds the thirteen the built-in tips answer:

| Tag | The situation |
|---|---|
| `quiet-player` | A player who speaks little. |
| `dominant-player` | A player who takes all the room. |
| `new-player` | A player new to the game or to the table. |
| `missing-player` | A player who is absent. |
| `dragging-fight` | A fight that goes on after it is decided. |
| `off-script` | The players do what was not planned. |
| `stalled-investigation` | The players are stuck in an investigation. |
| `low-energy` | The table is tired or distracted. |
| `rules-dispute` | The table disagrees on a rule. |
| `running-late` | The session runs out of time. |
| `discomfort` | A player seems uncomfortable with the content. |
| `short-on-prep` | The game master has little time to prepare. |
| `wrap-up` | The session ends. |

An application tags its own tips with these or with its own slugs. `Moment` names when the game master asks:
`Preparation`, `Opening`, `Play`, `Closing`, `Afterwards`.

A `Situation` is what the game master faces: one moment and 1 to 16 tags.

## How the advisor picks

`Advisor::advise()` picks, from its book, the tips that fit the moment of the situation and share at least one tag
with it. Each comes back as an `Advice`, with the tags of the tip that the situation named.

- The tips that share more tags come first.
- Among the tips that share as many, the order is drawn from the seed: the seed, a zero byte and the identifier of the
  tip, hashed with xxHash32, in increasing order. The same seed gives the same order; give the identifier of the session
  or the day as the seed to vary the advice from one to the other.
- The identifiers given in `$exclude` are left out: the tips already shown, or those the game master dismissed.
- At most `$limit` tips come back, 3 by default, 1 to 50.

## The built-in tips

`BuiltInTips::english()` and `BuiltInTips::french()` give the same seventeen tips, with the same identifiers, tags,
moments and sources; `BuiltInTips::forLocale()` gives the French ones for a locale whose language is `fr`, the English
ones otherwise. Each tip is written in its own words; a tip that draws on a known work names it, without quoting it,
and links to where it is published:

| Tip | Draws on |
|---|---|
| `prepare-situations` | Justin Alexander, ["Don't Prep Plots"](https://thealexandrian.net/wordpress/4147/roleplaying-games/dont-prep-plots), The Alexandrian |
| `three-clues` | Justin Alexander, ["The Three Clue Rule"](https://thealexandrian.net/wordpress/1118/roleplaying-games/three-clue-rule), The Alexandrian |
| `let-the-dice-answer` | Tana Pigeon, [*Mythic Game Master Emulator*](https://wordmillgames.com/page/mythic-gme.html) |
| `prepare-less-but-right` | Michael E. Shea, [*Return of the Lazy Dungeon Master*](https://slyflourish.com/returnofthelazydm/) |
| `pause-and-check-in` | John Stavropoulos, the [X-Card](https://docs.google.com/document/d/1SB0jsx34bWHZWbnNIVVuMjhDkrdFGo1_hSC2BWPlI3A/edit); Kienna Shaw and Lauren Bryant-Monk, the [*TTRPG Safety Toolkit*](https://ttrpgsafetytoolkit.com/) |

The other tips draw on the common practice of game masters and cite no work.
