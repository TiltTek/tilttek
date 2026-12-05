# tilttek/gm-screen

**Keep a game master's screen for each campaign: panels of rules, reference tables, conditions and notes, in the order
the game master places them.**

tilttek/gm-screen keeps the screen a game master looks at during play: one or more per campaign, each a set of panels
they choose — the rules they keep forgetting, the reaction and morale tables, the conditions of their system, a note on
the villain's plans. It knows no game system: the tables and the conditions live in their own catalogues, and a panel
names them by their keys.

- **Four kinds of panels.** Rules, written by the game master and never empty; a free note, empty or not; reference
  tables, named by their keys in the table index; conditions, named by their identifiers in the condition index.
- **Placed, not numbered.** A panel goes before or after another panel, by its key, or keeps its place among the others.
  Panels placed on the same side of one panel keep the order they were given; a placement that names a panel the
  screen lacks, or placements that loop, are refused.
- **Entries checked through ports.** A table or a condition is checked against its index when a panel first names it;
  an entry later gone from its catalogue does not block the screen, and the view tells the game master which ones are
  missing. Adapters read a `TableCatalogue` of `tilttek/reference-tables` and a `ConditionCatalogue` of
  `tilttek/conditions`.
- **Bounded.** 48 panels a screen, 64 entries a panel, 20 000 characters of text a panel, titles of one line.

The service is the only way to change a screen, and only its game master changes it, hands it over, deletes it and sees
it. Each change is made on the version read, kept by the store, then told to an observer, by identifiers only. The
service keeps no state between calls.

It is a plain PHP library: one service, value objects, ports, two adapters and a store kept in memory for tests.

## Status

| Part | State |
|---|---|
| `Screen`, `Panel`, `PanelKind`, `Placement`, `Side`: the screen and its panels, bounded and checked as a whole | Implemented and tested |
| The order of the panels from their placements, before or after another panel | Implemented and tested |
| `GmScreens`: create, change as a whole, add, change, place and remove a panel, hand over, delete, read | Implemented and tested |
| `View\ScreenView`: the panels in the order shown, with the entries their index no longer has | Implemented and tested |
| `Contract\TableIndex` and `Contract\ConditionIndex`, with the adapters to `tilttek/reference-tables` and `tilttek/conditions` | Implemented and tested |
| `Store\InMemoryScreenStore`: the store of the tests | Implemented and tested |
| A Symfony bundle: the Doctrine store, the indexes from the catalogues, a Stimulus display and a printed screen | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [Screens and panels](doc/screens.md) | The panels and their kinds, placements and the order shown, the service, the entries and the view. |
| [Extension points](doc/extension-points.md) | The store, the indexes and their adapters, the observer and its events. |
| [Exceptions](doc/exceptions.md) | `GmScreenException` and its exceptions. |
| [Testing](doc/testing.md) | The library's tests and benchmarks. |
| [Reference](doc/reference.md) | Every type of the library, with its role. |

## Quick start

```php
use Tilttek\GmScreen\Adapter\ConditionsIndex;
use Tilttek\GmScreen\Adapter\ReferenceTablesIndex;
use Tilttek\GmScreen\GmScreens;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Screen;

$screens = new GmScreens(
    $store,                                          // your Contract\ScreenStore
    new ReferenceTablesIndex($tableCatalogue),       // a TableCatalogue of tilttek/reference-tables
    new ConditionsIndex($conditionCatalogue),        // a ConditionCatalogue of tilttek/conditions
    $observer,                                       // your Contract\ScreenObserver, or null
);

$screens->create(new Screen('screen-1', 'campaign-1', 'member-1', 'The sunken keep', [
    Panel::rules('cover', 'Cover', "Half cover: +2 to AC.\nThree-quarters cover: +5 to AC."),
    Panel::tables('combat', 'Combat', ['reaction', 'morale'], Placement::before('cover')),
    Panel::conditions('states', 'Conditions', ['prone', 'frightened']),
    Panel::note('villain', 'The villain', 'Wants the bell, not the town.'),
]));

$screens->movePanel('screen-1', 'villain', Placement::after('combat'), 'member-1');

$view = $screens->view('screen-1', 'member-1');     // combat, villain, cover, states
// send $view->toArray() to the page; $view->panels[0]->missing lists the tables gone from the catalogue
```

## Requirements

PHP 8.5 or later, with `ext-mbstring`, `tilttek/reference-tables` and `tilttek/conditions`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
