# Checking that a puzzle has one solution

A puzzle with a second solution the author did not see is solved "wrong" by the players who find it. Two checks help
whoever prepares a scenario before the game: a board covered exactly, as a tiling, and the letters handed out to a
team. Both run when the scenario is written, not during the game.

## A board covered exactly

A `Uniqueness\CoverProblem` holds the cells of a board and every `Uniqueness\Placement` a piece may take: its
identifier, the cells it covers, and its kind of piece. A solution covers every cell once, never twice. A tiling, a box
of pentominoes, a sudoku or a seating plan are all such a board.

`Uniqueness\CoverSearch` looks for solutions with Knuth's Algorithm X — at each step, the cell with the fewest
placements left, covered by each of them in turn — and gives a `Uniqueness\CoverReport`:

| Field | Meaning |
|---|---|
| `outcome` | A `Uniqueness\Outcome`: `Unique`, `Ambiguous`, `Impossible` or `Undecided` |
| `solutions` | The identifiers of the placements of each solution found, in the order of the board |
| `complete` | Whether every possibility was tried |
| `steps` | The steps the search took |

Two rows of three cells hold three tilings of dominoes. A horizontal domino on the two left cells of the top row, given
as a clue, leaves one:

```php
use Tilttek\PuzzleBuilder\Uniqueness\CoverProblem;
use Tilttek\PuzzleBuilder\Uniqueness\CoverSearch;
use Tilttek\PuzzleBuilder\Uniqueness\Placement;

$board = new CoverProblem(['a1', 'a2', 'a3', 'b1', 'b2', 'b3'], [
    new Placement('h-a1', ['a1', 'a2'], 'domino'),
    new Placement('h-a2', ['a2', 'a3'], 'domino'),
    new Placement('h-b1', ['b1', 'b2'], 'domino'),
    new Placement('h-b2', ['b2', 'b3'], 'domino'),
    new Placement('v-1', ['a1', 'b1'], 'domino'),
    new Placement('v-2', ['a2', 'b2'], 'domino'),
    new Placement('v-3', ['a3', 'b3'], 'domino'),
]);
$search = new CoverSearch();

$search->search($board)->outcome;                // Outcome::Ambiguous: two tilings found, enough to say so
$search->search($board, 10)->solutions;          // the three tilings
$search->search($board->with('h-a1'))->outcome;  // Outcome::Unique
```

### Only a finished search says "unique"

The search stops at its limit of solutions, 2 by default: a second solution is enough to call the board ambiguous. It
also stops at its limit of steps, 100 000 by default and 10 000 000 at most, so that a board too large answers rather
than never. Hence:

| Outcome | When |
|---|---|
| `Ambiguous` | Two solutions or more found, whether or not the search ended |
| `Unique` | One solution, and every possibility tried |
| `Impossible` | No solution, and every possibility tried; or clues that overlap |
| `Undecided` | The search stopped at a limit with fewer than two solutions |

A preview shows the second solution as soon as one is found; it says "unique" only on `Unique`.

### Copies of a piece

Copies of one piece are not told apart: placements of the same kind of piece on the same cells are one, the first
kept, and swapping two dominoes gives no other solution. A piece of another kind on the same cells is another
placement.

The third argument of `CoverProblem` counts pieces: `['domino' => 2, 'monomino' => 2]` uses two of each in every
solution, no more and no less. A piece without a count is laid any number of times.

### Clues

`CoverProblem::with(...$placements)` gives the same board with placements every solution holds: the clue to print. A
placement unknown or given twice is refused; clues that overlap, or that use up a counted piece, make the board
`Impossible`.

### Bounds

A board holds 1 to 2 000 cells and 50 000 placements; a name — of a cell, a placement or a piece — 1 to 64 bytes; a
piece is counted 1 to 1 000 times; a search stops after 1 to 1 000 solutions. Out of them, `Exception\InvalidScenario`
says what was expected.

## A second word in the letters handed out

A team handed the tiles of `CHIEN` may also spell `NICHE`. `Uniqueness\TileAnagrams` finds the words of a lexicon
spelled with every tile once:

```php
use Tilttek\PuzzleBuilder\Uniqueness\TileAnagrams;

$anagrams = new TileAnagrams();
$anagrams->solutions(['C', 'H', 'I', 'E', 'N'], $lexicon);              // ['chien', 'niche', 'chine']
$anagrams->alternatives(['C', 'H', 'I', 'E', 'N'], 'chien', $lexicon);  // ['niche', 'chine']: to accept, or to rule out with a clue
```

- A tile may hold up to four letters, as `QU`: it is laid whole. With `QU`, `A`, `I` and `S`, `QUAIS` is spelled, never
  a word that splits the `Q` from its `U`.
- Tiles and words are compared the way answers are, through the `Answer\AnswerNormalizer` given to `TileAnagrams`: case
  folded, and accents dropped unless the normalizer keeps them — the rule of the game on accents.
- Two spellings of one word count once, under the first; a word the normalizer refuses, empty or of more than 200
  characters, is not one.
- A team is handed 1 to 50 tiles. The lexicon is read once, as it comes, so a generator over a large word list holds
  one word at a time.
