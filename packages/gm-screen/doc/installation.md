# Installation

```sh
composer require tilttek/gm-screen
```

The package needs PHP 8.5 or later, with `ext-mbstring`, which counts the characters of the texts. It requires
`tilttek/reference-tables` and `tilttek/conditions`, whose catalogues its adapters read.

An application gives `GmScreens`:

- a `Contract\ScreenStore` that keeps the screens in its database;
- a `Contract\TableIndex`: `Adapter\ReferenceTablesIndex` over the `TableCatalogue` the application builds once, or an
  index of its own;
- a `Contract\ConditionIndex`: `Adapter\ConditionsIndex` over the `ConditionCatalogue` of its system, or an index of its
  own;
- a `Contract\ScreenObserver`, to send its messages, or nothing.

The service keeps no state between calls, and the adapters only read catalogues that are plain data, so one instance
serves every request of a long-running worker. `Store\InMemoryScreenStore` keeps the screens in memory, for tests.
