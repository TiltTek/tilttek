# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the screens | Implement `Contract\ScreenStore`, and pass it to `GmScreens`. |
| Name the tables a panel may show | Pass `Adapter\ReferenceTablesIndex`, or implement `Contract\TableIndex`. |
| Name the conditions a panel may show | Pass `Adapter\ConditionsIndex`, or implement `Contract\ConditionIndex`. |
| Act on what happened | Implement `Contract\ScreenObserver`, and pass it to `GmScreens`. |

## The store

`Contract\ScreenStore` keeps the screens, each at a version:

- `screen()` gives one by its identifier, or null;
- `save()` keeps one at the next version and returns it. One at version 0 is new, and the store has none of its
  identifier; any other is kept only when the store holds it at that version, and `ScreenConflict` is raised otherwise,
  nothing kept;
- `delete()` forgets one when the store holds it at its version, and raises `ScreenConflict` otherwise, nothing
  forgotten;
- `screensOf()` gives the screens of a campaign, at most the limit, by identifier, and raises `InvalidScreen` for a
  limit below 1. A store reads them by an index on the campaign.

`Store\InMemoryScreenStore` keeps them in memory, as long as the object lasts: it is for tests. An application keeps
them in its database: a screen holds strings, an integer and its list of panels, which hold strings, an enumeration, a
list of keys and a placement of an enumeration and a key, and fit a JSON column, or rows of their own kept in the order
given. The store rebuilds each panel with `new Panel()` and the screen with `new Screen()`, which check them again.

## The indexes

`Contract\TableIndex::has()` and `Contract\ConditionIndex::has()` say whether an entry has the key or the identifier.
The service asks them once for each entry it checks, and once for each entry of a panel it shows: they answer from
memory, or from one indexed read.

| Adapter | Reads |
|---|---|
| `Adapter\ReferenceTablesIndex` | `TableCatalogue::has()` of `tilttek/reference-tables`. |
| `Adapter\ConditionsIndex` | `ConditionCatalogue::find()` of `tilttek/conditions`. |

A catalogue is plain data an application builds once and shares between requests; so are the adapters. An application
whose tables are kept per campaign, or whose game masters write their own, implements the index over its own query.

## The observer and its events

`Contract\ScreenObserver::notify()` is told each fact once the screen is kept, by identifiers only:

| Event | When | Carries |
|---|---|---|
| `Event\ScreenCreated` | A screen was created. | the campaign |
| `Event\ScreenChanged` | Its title or its panels were changed as a whole. | |
| `Event\PanelAdded` | A panel was added. | the panel's key |
| `Event\PanelChanged` | A panel was changed in place. | the panel's key |
| `Event\PanelMoved` | A panel was placed elsewhere. | the panel's key |
| `Event\PanelRemoved` | A panel was removed. | the panel's key |
| `Event\ScreenHandedOver` | It was handed to another game master. | the new game master |
| `Event\ScreenDeleted` | It was deleted. | the campaign |

Every event implements `Event\ScreenEvent`, whose `screen` is an identifier. An application sends a message from them —
through Messenger, with the identifiers alone — and reads the rest from the store: on `PanelChanged`, the game master's
other open pages reload the panel. The text of a panel never leaves the store in a message.
