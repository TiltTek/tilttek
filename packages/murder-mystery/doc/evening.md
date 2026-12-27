# The evening

## The script

A `Mystery` holds the script of a party, checked as a whole when it is built:

| Part | What it holds | Bounds |
|---|---|---|
| Rounds | How many times the host opens the next part of the booklets. | 1 to 10 |
| `Character` | A name, an introduction every guest reads, a booklet of one part per round — an empty part when a round brings nothing new — and whether the party may start without it. | 2 to 50; name 200 bytes, introduction 2,000, a part 20,000 |
| `Clue` | A text, the round that hands it out or none when the host does, and the character whose player alone receives it or none for every guest. | 200; text 2,000 bytes |
| Weapons, motives | What a guest may name, a label by identifier. | 50 each; label 200 bytes |
| `Accusation` | The solution: the culprit, and the weapon and the motive when the script asks. | |
| `HostGuide` | An opening to read aloud, and what the host needs to run each round. | opening and each round 5,000 bytes |

A character has no gender to cast by: each guest picks the role they want. The texts take line breaks, never other
control characters.

```php
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\HostGuide;
use Tilttek\MurderMystery\Mystery;

$manor = new Mystery('manor', 'Death at the Manor', 3, [
    new Character('butler', 'Mr. Graves', 'Has served the family for forty years.', ['You polished the silver.', '', 'You saw the cook in the garden.']),
    new Character('cook', 'Mrs. Pike', 'Rules the kitchen.', ['You were in the kitchen.', 'You hid the rope.', 'You did it.']),
    new Character('heir', 'Lady Ada', 'Back from abroad.', ['You arrived late.'], optional: true),
], new Accusation('cook', 'rope', 'revenge'),
    weapons: ['candlestick' => 'A silver candlestick', 'rope' => 'A length of rope'],
    motives: ['greed' => 'Greed', 'revenge' => 'Revenge'],
    clues: [
        new Clue('will', 'The will leaves everything to the heir.', round: 1),
        new Clue('note', 'A note in the butler\'s pocket.', round: 2, character: 'butler'),
        new Clue('footprint', 'A muddy footprint by the door.'),
    ],
    guide: new HostGuide('Good evening, and welcome to the manor.', [
        'Serve the starters. Move on once everyone has introduced their character.',
        'Lord Ashby is found dead as the round opens. Hand out the footprint if the talk dies down.',
    ]),
);
```

The script is the host's: `MurderMystery::mystery()` gives it whole, solution included, and the application shows it to
the host only.

### The host guide

`MurderMystery::guide()` gives the host the opening and the guide of each round: when the victim dies, when to hand out
a clue, when to move on. `HostGuide::round()` reads one round, empty when the guide says nothing of it.

The guide holds neither the solution, nor the booklets, nor the clues: print or export it alone, and it can stay on the
table. The library does not read its texts: whoever writes the script keeps the culprit out of them.

## The casting

`plan()` keeps a new `Party` of a mystery, with its host and the roles already handed out. The host plays no role: they
know the solution. Until the first round, the host casts a guest with `cast()`, recasts them the same way, and takes a
role back with `uncast()`; another guest may not play a character already played.

`suggest()` reads the characters each guest wishes for, the most wished first, and suggests a role for each guest not
cast yet: the first wishes first, then the second ones, and so on; between two guests wishing for a character at the
same rank, the one listed first gets it. It writes nothing: the host casts what they keep.

`roles()` tells every guest who plays which character. `start()` opens the first round, once every character the script
does not mark optional is played.

### Latecomers and replacements

Between the first round and the reveal, the cast no longer moves, except in two ways:

- `castLate()` gives a latecomer an optional character nobody plays;
- `replace()` gives the role of a guest who left to a newcomer, who plays none yet.

Either one reads the booklet of their role as far as the evening has opened it, and the clues their character received,
never those of another. The guest who left no longer sees the party; their accusation goes with them, and the newcomer
makes their own. The library does not remember who left: a guest who comes back in another role still knows the secrets
of the first, which the host weighs before casting them.

## The rounds and the clues

`nextRound()` opens the next round; after the last, it opens the accusations. A guest reads their booklet with
`booklet()`: its introduction alone before the first round, the parts up to the round reached while the rounds are
played, every part from the accusations on. The host reads the booklet of any guest, and prints every booklet whole with
`booklets()`.

`clues()` gives the clues handed out so far, in the order of the script: those of each round reached, and those the host
handed out with `handOut()`, between the first round and the reveal. A guest receives the clues for every guest and
those for their own character; the host sees them all.

## The accusations and the reveal

Once every round is played, each guest names the culprit with `accuse()`, and the weapon and the motive when the
solution asks for them; the mystery refuses a name it does not hold. A new accusation replaces the guest's last one,
until the host calls `reveal()`. `accuse()` answers with the accusation kept, never the party: the guest learns nothing
of the others' accusations.

`reveal()` and then `result()` give a `Reveal`: the solution, and what each accusation gave — correct when it names the
culprit and every part the solution asks, partial when it names the culprit only, wrong otherwise. `rightGuests()` lists
the guests who were right. Before the reveal, nobody but the host reads the accusations, and nobody reads the solution.

## On tilttek/puzzle-builder

`Accusation` is the puzzle-builder `AnswerCheck` of the solution: `Accusation::guess()` writes an accusation as a guess,
`culprit|weapon|motive`, and `check()` compares each part in constant time. `Mystery::$scenario` is a puzzle-builder
scenario whose finale, `accusation`, opens only when the host opens it; the riddles the script passes to `Mystery`, a
coded letter or a locked box, are its other puzzles, run by puzzle-builder's `PuzzleEngine` with its hints and its limit
on guesses.

## Who sees what

| Member | Sees |
|---|---|
| The host | The whole party, every booklet, every clue handed out, the guide, the accusations; runs every move. |
| A guest | The stage, who plays whom, their own booklet as far as it is opened, the clues they received, the result after the reveal; accuses. |
| Anyone else | Nothing: `PartyNotFound`, as for a party that does not exist. |
