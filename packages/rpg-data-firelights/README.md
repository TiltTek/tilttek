# tilttek/rpg-data-firelights

The rules of Firelights, the solo or cooperative journey game of René-Pier Deshaies-Gélinas (Fari RPGs), that a tool
reads as records — approaches, actions, results, Curses and cards —, imported into the format of
`tilttek/rpg-systems`, each record carrying the source, the licence and the attribution of the material. The records
are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Firelights, product of Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and licensed for our use under the Creative Commons Attribution 4.0 License (https://creativecommons.org/licenses/by/4.0/)

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays this attribution; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `firelights`, version `2026-12-26`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material |

| Records | Section of the page |
|---|---|
| 3 terms `approach.…`, 3 `outcome.…` | Creating Your Firelight, Making An Action |
| 7 terms `action.…`, with their modifier and three results | The Actions |
| 4 terms `curse.…`, and the difficulty numbers `curse`: their Strength | Fighting Curses |
| Dice expression `action`, `2d6` | Making An Action |
| Difficulty numbers `approaches`, `cards`, `journey` and `oracle`: the modifiers, the value of the cards, the Fatigue track and the beacons | The Basics, The Game, The Actions, Fatigue |

The setting, the drawings and the design points are not taken.

## Usage

```shell
composer require tilttek/rpg-data-firelights
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-firelights');

$system->term('curse.talon')->names->in('en');          // "Talon"
$system->dice('action')->notation;                      // "2d6"
$system->difficulty('curse')->number('talon');          // 13
$system->difficulty('approaches')->number('starting');  // [2, 1, 0]

echo new AttributionRenderer()->html($system);
```

The package's type is `tilttek-rpg-data`: `InstalledDataPackages` finds it among the packages Composer installed and
refuses it when a document does not match the digest of the manifest.

## Documentation

| Document | What it covers |
|---|---|
| [Usage](doc/usage.md) | Loading the system, reading its records, showing them with their attribution, and testing the code that reads them. |
| [Extension points](doc/extension-points.md) | What an application lays over the records. |

## Requirements

`tilttek/rpg-systems` 0.2, which reads the package, and Composer 2.2 or later.

## Source and changes

The records were read on 26 December 2026 from the [Firelights Creator
Kit](https://farirpgs.com/firelights/creator-kit). The page gives no version: the version of the system is the date it
was read. A web page is no file whose digest holds: the manifest names no upstream file.

The material was adapted:

- the descriptions are short summaries written for this package, not the text of the page.

No French translation was found.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 4.0 International
licence](https://creativecommons.org/licenses/by/4.0/) (CC BY 4.0); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
