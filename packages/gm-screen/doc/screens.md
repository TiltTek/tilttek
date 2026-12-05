# Screens and panels

## A screen

A `Screen` belongs to one campaign and one game master, by their identifiers, and holds a title of one line and up to
48 panels. A campaign may have several screens — one for combat, one for the city —, each with an identifier of its
own. The screen is a value: each change returns a new one, checked as a whole.

| Bound | Value |
|---|---|
| Panels a screen holds | 48 (`Screen::MAX_PANELS`) |
| Title of a screen or of a panel | one line of 1 to 120 characters (`Screen::MAX_TITLE`, `Panel::MAX_TITLE`) |
| Text of rules or of a note | 20 000 characters (`Panel::MAX_BODY`) |
| Tables or conditions a panel names | 1 to 64 (`Panel::MAX_REFERENCES`) |
| Identifier of a screen, a campaign or a member | 1 to 128 letters, digits, `_`, `.`, `:` or `-`, starting with a letter |
| Key of a panel | 1 to 64 of the same characters, starting with a letter |
| Key of a table or identifier of a condition | 1 to 128 of the same characters, starting with a letter or a digit |

The texts are valid UTF-8, trimmed and counted in characters. A title holds no control character; a text keeps its line
breaks and tabulations, its line ends written `\n`. Neither holds the characters that reverse the direction of a text.

## Panels

A `Panel` is found by its key within its screen, and shows one `PanelKind`:

| Kind | Built with | Holds |
|---|---|---|
| `Rules` | `Panel::rules()` | Rules of the table, written by the game master: a text, never empty. |
| `Note` | `Panel::note()` | A free note: a text, empty or not. |
| `Tables` | `Panel::tables()` | Reference tables, by their keys in the table index, in the order shown. |
| `Conditions` | `Panel::conditions()` | Conditions, by their identifiers in the condition index, in the order shown. |

A panel of tables or conditions holds no text; a panel of rules or of a note names no entry. A panel names an entry once.
The panel holds the keys alone: the application reads the table or the condition from its catalogue when it shows the
panel, in the reader's language.

## Placements and the order shown

A panel without a `Placement` keeps the place it was given among the panels. A panel with one goes just before or just
after the panel it names, by its key:

```php
Panel::tables('combat', 'Combat', ['reaction'], Placement::before('cover'));
Panel::note('villain', 'The villain', placement: Placement::after('combat'));
```

`Screen::$panels` keeps the panels in the order they were given; `Screen::ordered()` gives them in the order shown:

- the panels without a placement, in the order given;
- before each panel, the panels placed before it, in the order given; after it, the panels placed after it, in the
  order given;
- each placed panel with the panels placed next to it in turn.

So `a`, then `b` before `a`, then `c` before `a` shows `b`, `c`, `a`; and a panel placed after a panel that is itself
placed follows it wherever it goes. A placement never names the panel itself, nor a panel the screen lacks, and
placements never loop: `InvalidScreen` names the panel at fault. A panel others are placed next to is removed only once
they are placed elsewhere. The order is computed in linear time when the screen is built.

## The service

`GmScreens` is the only way to change a kept screen. Every change but `create()` is asked by a member, and only the
screen's game master makes it:

| Method | What it does | Tells |
|---|---|---|
| `create()` | Keeps a new screen at version 0. | `ScreenCreated` |
| `change()` | Replaces the title and the panels as a whole, made on the version read. The campaign and the game master stay. | `ScreenChanged` |
| `addPanel()` | Adds a panel whose key the screen does not hold, after the others or where its placement puts it. | `PanelAdded` |
| `changePanel()` | Replaces a panel in place, keeping its placement. | `PanelChanged` |
| `movePanel()` | Places a panel before or after another, or back among the panels without a placement. | `PanelMoved` |
| `removePanel()` | Removes a panel. | `PanelRemoved` |
| `handOver()` | Hands the screen to another game master. | `ScreenHandedOver` |
| `delete()` | Deletes the screen. | `ScreenDeleted` |
| `screen()`, `screens()` | Read one screen, or the screens of a campaign by identifier, up to 1 000. | |
| `view()` | Shows the screen to its game master. | |

A change that leaves the screen as it was — a panel changed to itself, moved to where it is, a screen handed to its own
game master — keeps nothing and tells nothing. Each change reads the screen, changes it, keeps it at the next version,
then tells the observer once. When a screen changed since it was read, the store raises `ScreenConflict` and nothing
is kept.

## Tables and conditions

A table or a condition is checked against its index when a panel first names it: on `create()`, every entry; on
`change()`, `addPanel()` and `changePanel()`, only the entries the screen did not name before, in a panel of the same
kind. An entry the index lacks raises `UnknownReference`, which carries the panel, the kind and the entry, and nothing
is kept. A table removed from its catalogue after a screen named it does not block the screen's later changes.

## The view

`view()` gives a `View\ScreenView`: the panels in the order shown, each a `View\PanelView` with `missing`, the entries
its index no longer has, in the order the panel names them. `isComplete()` says whether nothing is missing, for one
panel or for the screen. `toArray()` gives plain arrays for a page or a JSON response:

```php
[
    'screen' => 'screen-1',
    'campaign' => 'campaign-1',
    'title' => 'The sunken keep',
    'version' => 2,
    'panels' => [
        ['key' => 'combat', 'kind' => 'tables', 'title' => 'Combat', 'body' => '', 'references' => ['reaction', 'morale'], 'missing' => ['morale']],
        ['key' => 'cover', 'kind' => 'rules', 'title' => 'Cover', 'body' => "Half cover: +2 to AC.", 'references' => [], 'missing' => []],
    ],
]
```

The view holds the texts of the game master: it is for the game master's page alone, never for a message.
