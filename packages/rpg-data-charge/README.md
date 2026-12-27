# tilttek/rpg-data-charge

The rules of Charge, the generic system of René-Pier Deshaies-Gélinas (Fari RPGs) based on Blades in the Dark, that a
tool reads as records — actions, dice pools, results, consequences, momentum and clocks —, imported into the format of
`tilttek/rpg-systems`, each record carrying the source, the licence and the attribution of the material. The records
are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Charge, product of Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and licensed for our use under the Creative Commons Attribution 4.0 License (https://creativecommons.org/licenses/by/4.0/). This work is also based on Blades in the Dark (found at http://www.bladesinthedark.com/), product of One Seven Design, developed and authored by John Harper, and licensed for our use under the Creative Commons Attribution 3.0 Unported license (http://creativecommons.org/licenses/by/3.0/).

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays these two credits; `AttributionRenderer` of `tilttek/rpg-systems` gives them
for the records a page shows, and `ATTRIBUTION.txt` holds them as text. Naming Charge, Blades in the Dark and their
authors implies no endorsement of this package.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `charge`, version `1.2`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material |

| Records | Section of the file |
|---|---|
| 12 terms `action.…`, 3 `detail.…` | Character Creation |
| 3 terms `risk.…`, 3 `effect.…`, 4 `outcome.…` | Action Rolls |
| 2 terms `boost.…`, 3 `teamwork.…` | Boosting Action Rolls, Team work |
| 5 terms `consequence.…`, and the difficulty numbers `consequence-rating` | Consequences |
| 5 dice expressions, `pool-0` to `pool-4` | Rolling Dice |
| Difficulty numbers `outcome`, `determination` and `mission`, method `highest-die`: the lowest result of each band | Action Rolls, Fortune Rolls, Determination Roll, World Extra |
| Difficulty numbers `momentum`, `clock` and `character`: what is gained and spent, the segments, the starting numbers | Momentum, Flashbacks, Clocks, Health and Condition, Character Creation |

The design notes, the advice, the shorter lists of actions they suggest, the hook cards — left blank in the file — and
the logos “Powered by Charge” are not taken.

## Usage

```shell
composer require tilttek/rpg-data-charge
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-charge');

$system->term('action.sneak')->names->in('en');                // "Sneak"
$system->dice('pool-2')->notation;                             // "2d6kh1"
$system->difficulty('outcome')->band('partial')?->number;      // 4, the lowest result of a partial success
$system->difficulty('consequence-rating')->number('high');     // 3
$system->difficulty('clock')->number('sizes');                 // [4, 6, 8]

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

The records were read from `charge-srd.md`, the text of the [Charge SRD](https://farirpgs.itch.io/charge-srd), whose
size and SHA-256 digest are in the manifest. itch.io gives the file at an address that expires: the manifest names the
page that offers it. The file gives no version: `1.2` is that of the release notes of the page.

The material was adapted:

- the descriptions are short summaries written for this package, not the text of the file;
- a pool of dice is written as the highest of its dice, `2d6kh1`, and a pool without dice as the lowest of two,
  `2d6kl1`;
- the links of the credits are written as plain addresses.

The page announces a French translation, which was not found: its address has expired.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 4.0 International
licence](https://creativecommons.org/licenses/by/4.0/) (CC BY 4.0), and what comes from Blades in the Dark under the
[Creative Commons Attribution 3.0 Unported licence](https://creativecommons.org/licenses/by/3.0/) (CC BY 3.0); see
`LICENSE`.

The package, its tests included, is distributed under CC BY 4.0. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
