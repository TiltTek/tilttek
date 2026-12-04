# tilttek/flashcards

**Learn a game system's rules and tables by heart: review cards drawn from its rules and reference tables, each shown
again right before it would be forgotten.**

tilttek/flashcards turns what a game system already describes into cards to learn. A condition, a skill, an attribute
or a named roll of `tilttek/rpg-systems`, or any rule of `tilttek/rules-lookup`, gives a card with its title on the
front — `Prone` — and its text on the back; a row of a reference table of `tilttek/reference-tables` gives a card with
the table and the row on the front — `Armor — Plate` — and the cell of one column on the back — `18`. The cards are
scheduled by `phil/spaced-repetition`: the learner answers Again, Hard, Good or Easy, and the card comes back when its
recall would fall to the retention aimed for.

- **Drawn, not copied.** A card is identified by where it comes from — `rule/srd-5.2@5.2.1:condition.prone`,
  `table/srd-5.2/armor/plate/ac` —, so the same rule drawn again keeps its schedule. Every card keeps the source and
  licence of its material, and a deck credits each source once.
- **Both ways.** A card asks from the name to its meaning, from the meaning to the name, or both, each with a schedule
  of its own.
- **In the reader's language.** Fronts and backs are texts by locale, with the fallbacks of `tilttek/rpg-systems`.
- **Sessions.** The cards of a deck due now, in order: learning cards, then due reviews the most likely forgotten
  first, then new cards in the deck's order, each within a limit; with what the deck holds beyond the limits.
- **Buttons that show their wait.** The wait each of the four answers would give, « 10 min », « 2 days ».
- **Changed material.** The fingerprint of each card tells which cards now teach something else, so their schedules
  can start again, and which cards were added or removed.
- **Typed answers.** A typed answer compared with the back, without regard to case, accents, punctuation or spaces: a
  slip of a letter is close, a wrong number is wrong, and the verdict offers Good, Hard or Again.

It is a plain PHP library on `phil/spaced-repetition`, `tilttek/rpg-systems`, `tilttek/rules-lookup` and
`tilttek/reference-tables`. It keeps no state: the decks and the learners' schedules belong to the application.

## Status

| Part | State |
|---|---|
| `Flashcard`, `CardKind`, `Direction`: cards, their faces, their source, reverse cards, fingerprints | Implemented and tested |
| `CardsFromRules`, `CardsFromTables`: cards drawn from rules, systems and reference tables | Implemented and tested |
| `Deck`, `DeckChanges`: decks, their categories and sources, cards added, changed and removed | Implemented and tested |
| `Study`, `StudySession`, `StudyItem`: sessions, answers, waits, schedules sent back to new | Implemented and tested |
| `AnswerCheck`, `Verdict`: typed answers compared with the back | Implemented and tested, fuzzed |
| A Symfony bundle with its review pages and its schedule store | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing, a first session. |
| [Cards and decks](doc/cards.md) | Cards, identifiers, sources, directions, decks and changes. |
| [Studying](doc/studying.md) | Sessions, answers, waits, typed answers and the schedules to keep. |
| [Extension points](doc/extension-points.md) | What the application provides, and what is stable. |
| [Exceptions](doc/exceptions.md) | `FlashcardsExceptionInterface` and its exceptions. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/flashcards
```

```php
use Phil\SpacedRepetition\Rating;
use Tilttek\Flashcards\CardsFromRules;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\Direction;
use Tilttek\Flashcards\Study;
use Tilttek\RpgSystems\Translations;

$deck = new Deck('conditions', Translations::of(['en' => 'Conditions', 'fr' => 'États']),
    new CardsFromRules()->fromSystem($system, Direction::Both, 'condition'));

$study = new Study();
$session = $study->session($deck, $schedulesOfThisLearner, new DateTimeImmutable());

$item = $session->first();
echo $item->flashcard->front('fr');                 // « À terre »
$study->waits($item, new DateTimeImmutable());      // [1 => 60, 2 => 330, 3 => 600, 4 => 604800]

$outcome = $study->answer($item, Rating::Good, new DateTimeImmutable());
// Keep $outcome->card, the new schedule, and $outcome->log, the review.
```

## Requirements

PHP 8.5 or later, with the `intl` and `mbstring` extensions.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
