# Reference

Every public type of the package, with its role. The types marked internal may change in any version.

## Screens

| Type | Role |
|---|---|
| `GmScreens` | The service: create, change, add, change, place and remove a panel, hand over, delete, read and view. |
| `Screen` | A game master's screen for one campaign: its title and its panels, in the order given and in the order shown. |
| `Panel` | A panel of a screen, found by its key: rules, a note, tables or conditions, and its placement. |
| `PanelKind` | Rules, tables, conditions or note. |
| `Placement` | Before or after another panel, by its key. |
| `Side` | Before or after. |

## Views

| Type | Role |
|---|---|
| `View\ScreenView` | A screen as its game master sees it: its panels in the order shown. |
| `View\PanelView` | A panel as shown, with the entries its index no longer has. |

## Ports, adapters and stores

| Type | Role |
|---|---|
| `Contract\ScreenStore` | Keeps the screens at a version, deletes them and reads those of a campaign. |
| `Contract\ScreenObserver` | Told of the events of a screen. |
| `Contract\TableIndex` | Whether a reference table has the key. |
| `Contract\ConditionIndex` | Whether a condition has the identifier. |
| `Adapter\ReferenceTablesIndex` | The tables of a `TableCatalogue` of `tilttek/reference-tables`. |
| `Adapter\ConditionsIndex` | The conditions of a `ConditionCatalogue` of `tilttek/conditions`. |
| `Store\InMemoryScreenStore` | The screens in memory, for tests. |

## Events

| Type | Role |
|---|---|
| `Event\ScreenEvent` | Every event: the screen. |
| `Event\ScreenCreated` | A screen was created for a campaign. |
| `Event\ScreenChanged` | Its title or its panels were changed as a whole. |
| `Event\PanelAdded` | A panel was added. |
| `Event\PanelChanged` | A panel was changed in place. |
| `Event\PanelMoved` | A panel was placed elsewhere. |
| `Event\PanelRemoved` | A panel was removed. |
| `Event\ScreenHandedOver` | It was handed to another game master. |
| `Event\ScreenDeleted` | It was deleted. |

## Exceptions

| Type | Role |
|---|---|
| `Exception\GmScreenException` | Every exception of the library. |
| `Exception\InvalidScreen` | A value out of its shape or its bounds, a placement that cannot be kept, or a panel the screen lacks. |
| `Exception\UnknownReference` | A panel names a table or a condition its index lacks. |
| `Exception\ScreenRefused` | A change the service does not allow. |
| `Exception\ScreenNotFound` | No screen has the identifier. |
| `Exception\ScreenConflict` | The screen changed since it was read. |

## Internal

| Type | Role |
|---|---|
| `Internal\Identifier` | The shape of an identifier, of a key and of a reference, and lists of distinct references. |
| `Internal\Text` | One line or lines of text, checked and bounded. |
| `Internal\Ordering` | The order of the panels from their placements. |
