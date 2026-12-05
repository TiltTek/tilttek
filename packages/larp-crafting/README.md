# tilttek/larp-crafting

**Run crafting in a LARP: skills, workshops and minutes of game time for each recipe, ingredients taken at the start,
signed item cards the staff can check.**

tilttek/larp-crafting is a plain PHP library on `tilttek/crafting`. The recipe book stays the one of `tilttek/crafting`
— ingredients by item or by tag, tools, outputs, evolutions —; this package adds the rules of a live-action game to
each recipe and runs the craft on the field: a smith at the forge takes two pieces of metal, works for thirty minutes
of game time, and comes back for the sword and the card to keep with it.

- **Rules per recipe**: up to 8 skills at a level of 1 to 20, a workshop — a forge, a laboratory —, 0 to 1 440 minutes
  of game time per repetition, and when it may be crafted: on the field by default, between two games, or both.
- **One configuration**: the rules sit next to the ingredients in the plain values `tilttek/crafting` reads, and are
  written back with them; the reader is fuzzed.
- **Why not, in sentences**: the character's skills, the moment and the workshop are checked before anything moves,
  and every reason to refuse is given.
- **Ingredients at the start, items at the end**: a timed craft takes its ingredients in one atomic craft of the
  inventory and gives its items, once ready and collected, in a second one; an interrupted craft loses its
  ingredients. A recipe without time is crafted at once.
- **Safe on a bad network**: each craft has a key; asked again after a cut, it resumes without moving any item twice,
  and concurrent requests are settled by versions.
- **Item cards the staff can check**: one card per item given, with its tags, a serial number and a code of 12
  characters — HMAC-SHA-256 under a key derived by HKDF from the game's secret, in Crockford's base 32 so I, L and O
  typed by mistake still read —, an expiry, and four previous secrets still accepted.
- **Worker-safe**: immutable values, a stateless service, events that name identifiers only.

## Status

| Part | State |
|---|---|
| `LarpRecipe`, `SkillRequirement`, `CraftingWindow` | Implemented and tested |
| `LarpRecipeBook` and its plain-value form | Implemented and tested, fuzzed |
| `Skills`, `CraftingContext`, `Eligibility` | Implemented and tested |
| `LarpCrafter`: preview, startable, start, collect, interrupt | Implemented and tested |
| `Job`, `JobState` and their stored form | Implemented and tested |
| `ItemCards`, `ItemCard`, `CardSigner`, `CardCheck` | Implemented and tested |
| Events `CraftStarted`, `CraftFinished`, `CraftInterrupted` | Implemented and tested |
| The job store in memory and its contract | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [Writing recipes](doc/writing-recipes.md) | Skills, workshops, minutes, windows, the configuration. |
| [Crafting on the field](doc/crafting.md) | Preview, startable recipes, start, collect, interrupt, resuming after a cut. |
| [Item cards](doc/item-cards.md) | Serial numbers, codes, expiry, checking a card, replacing a secret. |
| [Storing](doc/storing.md) | The job store contract, the stored form, versions. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-crafting
```

```php
use Tilttek\LarpCrafting\CraftingContext;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpRecipeBook;
use Tilttek\LarpCrafting\Skills;
use Tilttek\LarpCrafting\Store\InMemoryJobStore;

$book = LarpRecipeBook::fromArray(['recipes' => [
    'iron-sword' => [
        'ingredients' => [['tag' => 'metal', 'quantity' => 2], ['item' => 'anvil', 'consumed' => false]],
        'outputs' => [['item' => 'iron-sword']],
        'skills' => ['smithing' => 3],
        'workshop' => 'forge',
        'minutes' => 30,
    ],
]]);

$crafter = new LarpCrafter($book, $inventory, new InMemoryJobStore(), $dispatcher, $clock);
$skills = Skills::of(['smithing' => 3]);                         // read from the character sheet
$job = $crafter->start($character, 'iron-sword', 'craft-81f2', $skills, CraftingContext::onField('forge'));
$job->readyAt;                                                   // thirty minutes of game time later
$finished = $crafter->collect('craft-81f2');                     // the sword is given, once
$cards = $itemCards->issue($finished, ['iron-sword' => ['metal', 'weapon']]);
```

## Requirements

PHP 8.5 or later; `tilttek/crafting` for the recipe book and the inventory, `phil/resource` for the holders,
`psr/clock` and `psr/event-dispatcher`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
