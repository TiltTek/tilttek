# tilttek/rpg-data-24xx

The rules of 24XX, the science-fiction system of Jason Tocci, that a tool reads as records — skills, specialties, gear,
rolls and outcomes —, imported into the format of `tilttek/rpg-systems`, each record carrying the source, the licence
and the attribution of the material. The records are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

24XX rules are CC BY Jason Tocci.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays it; `AttributionRenderer` of `tilttek/rpg-systems` gives it for the records a
page shows, and `ATTRIBUTION.txt` holds it as text.

The author asks that 24XX, not 2400, be used in the name of a game, and that neither his name nor the text be used in a
product that promotes bigotry. Naming 24XX and its author implies no endorsement of this package.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `24xx`, version `1.41`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material |

| Records | Section of the file |
|---|---|
| 17 terms `skill.…`, 6 `specialty.…`, 3 `origin.…` | Characters |
| 3 terms `armor.…`, 7 `cybernetic.…`, 6 `tool.…`, 6 `weapon.…`, 7 `ship-function.…` | Gear |
| 20 terms each `surname.…`, `nickname.…`, `demeanor.…`, `ship-name.…` | Details: its four tables of 20 entries |
| 12 dice expressions: `skill` `1d6`, `skill-hindered` `1d4`, `skill-d8` to `skill-d12`, each also `-helped`, `job-pay` and `job-search` | Rules, and Details for the jobs |
| Difficulty numbers `outcome` and `job-search`, method `highest-die`: the lowest result of each band | Rules and Details |
| Difficulty numbers `credits`, method `cost`: starting credits and prices | Rules and Gear |

The table of contacts, whose entries are characters of the setting, and the design notes are not taken.

## Usage

```shell
composer require tilttek/rpg-data-24xx
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-24xx');

$system->term('skill.hacking')->names->in('en');           // "Hacking"
$system->dice('skill-d8-helped')->notation;                // "{1d8, 1d6}kh1"
$system->difficulty('outcome')->band('setback')?->number;   // 3, the lowest result of a setback
$system->difficulty('credits')->number('hardsuit');         // 3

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

The records were read from `24XX SRD.txt`, version 1.41, the text the author offers on [his
page](https://jasontocci.itch.io/24xx), whose size and SHA-256 digest are in the manifest. itch.io gives the file at an
address that expires: the manifest names the page that offers it.

The material was adapted:

- a roll helped by circumstances is written as the highest of two dice, `{1d8, 1d6}kh1`;
- the descriptions are short summaries written for this package, not the text of the file.

A French translation of version 1.3 exists, by Blondin, under CC BY 4.0. It is not in this package, whose records follow
version 1.41.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) licence (`CC-BY-4.0`); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
