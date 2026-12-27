# tilttek/rpg-data-breathless

The rules of the second edition of Breathless, the survival horror game of René-Pier Deshaies-Gélinas (Fari RPGs), that
a tool reads as records — skills, positions, rolls, results and random tables —, imported into the format of
`tilttek/rpg-systems`, each record carrying the source, the licence and the attribution of the material. The records
are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on Breathless, published by Fari RPGs (https://farirpgs.com/), developed and authored by Rene-Pier Deshaies-Gelinas, and is licensed for use under the Open RPG Creative License. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-breathless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

The attribution carries the ORC notice. A page that shows these records displays it; `AttributionRenderer` of
`tilttek/rpg-systems` gives it for the records a page shows, and `ATTRIBUTION.txt` holds it as text. It is the
publisher's own [credit text](https://farirpgs.com/breathless/creator-kit/license), copied as it is: the publisher
writes the name of René-Pier Deshaies-Gélinas there without its accents.

## Reserved Material

This package holds no Reserved Material of its own. The publisher designates all the content of Breathless as Licensed
Material. Breathless and Fari RPGs are named only to identify the source of the material, which implies no connection
with, sponsorship by or endorsement from Fari RPGs.

## Expressly Designated Licensed Material

None.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `breathless`, version `2e`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material and the notices the ORC License asks for |

| Records | Section of the page |
|---|---|
| 6 terms `skill.…`, 5 `position.…` | Breathless, Position |
| 20 terms `weapon.…`, 12 `long-range-weapon.…`, 20 `occupation.…`, 20 `location.…` | Rolling Tables |
| 6 dice expressions: `rating-d4` to `rating-d12`, and `grit` `1d12` | Checks, Grit |
| Difficulty numbers `check`, `luck`, `loot` and `item`, method `highest-die`: the lowest result of each band | Checks, Loot Checks, Items |
| Difficulty numbers `ratings`, method `die-ladder`: the steps d4 to d12 and the starting ratings | Breathless, Checks |
| Difficulty numbers `harm`: where a character is Vulnerable, the Harm of a Consequence and what a Safe Rest clears | Consequences & Harm, Safe Rest |

The tables of complications and missions, whose entries are sentences, and the design guidelines are not taken.

## Usage

```shell
composer require tilttek/rpg-data-breathless
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-breathless');

$system->term('skill.bash')->names->in('en');              // "Bash"
$system->dice('grit')->notation;                           // "1d12"
$system->difficulty('loot')->band('item')?->number;        // 5, the lowest result that finds an Item
$system->difficulty('ratings')->number('ladder');          // [4, 6, 8, 10, 12]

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

The records were read on 26 December 2026 from [Breathless SRD, second
edition](https://farirpgs.com/breathless/creator-kit/breathless-srd/). A web page is no file whose digest holds: the
manifest names no upstream file.

The material was adapted:

- a rating is named by its die, `rating-d8`, and the steps are a list of sides;
- the descriptions are short summaries written for this package, not the text of the page.

The French translation is of version 1.0, and its page does not name its licence. It is not in this package, whose
records follow the second edition.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [ORC License](https://paizo.com/orclicense), registered with the United States
Copyright Office at TX 9-307-067; see `LICENSE`. Its Composer licence identifier is `LicenseRef-ORC`, the ORC License
having no SPDX identifier.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
