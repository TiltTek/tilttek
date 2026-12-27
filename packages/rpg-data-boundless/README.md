# tilttek/rpg-data-boundless

The rules of Boundless, the peril fantasy game of René-Pier Deshaies-Gélinas (Fari RPGs), that a tool reads as records
— attributes, positions, rolls, enemies and random tables —, imported into the format of `tilttek/rpg-systems`, each
record carrying the source, the licence and the attribution of the material. The records are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on Boundless, published by Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and is licensed for use under the Open RPG Creative License. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-boundless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

The attribution carries the ORC notice. A page that shows these records displays it; `AttributionRenderer` of
`tilttek/rpg-systems` gives it for the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Reserved Material

This package holds no Reserved Material of its own. Boundless and Fari RPGs are named only to identify the source of
the material, which implies no connection with, sponsorship by or endorsement from Fari RPGs.

## Expressly Designated Licensed Material

None.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `boundless`, version `1.4`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material and the notices the ORC License asks for |

| Records | Section of the page |
|---|---|
| 4 attributes, `strength`, `agility`, `presence`, `willpower`, from 0 to 6 | Attributes, Advancements, Critical Saves |
| 4 terms `condition.…`, 5 `position.…`, 3 `pool.…` | Slots, Position, Pools |
| 6 terms each `physique.…`, `age.…`, `look.…`, `speech.…`, `physical-spell.…`, `physical-effect.…`, `ethereal-spell.…`, `ethereal-effect.…` | The d6 tables of Details |
| 17 dice expressions: the Pools `pool-p2` to `pool-p8`, the Fortune Rolls, the Damage by enemy and by Position, `short-rest`, `starting-coins` | Tools, Combat, Recovery, Slots |
| Difficulty numbers `position`, method `hit-face`: the lowest face that is a Hit | Position |
| Difficulty numbers `check` and `critical-save`, method `hits`: the fewest Hits of each band | Checks, Critical Saves |
| Difficulty numbers `enemy`, method `hit-points`: the fewest Hit Points of each kind of enemy, and the most under `maximum` | Combat |
| Difficulty numbers `character`, method `creation`: scores, base Hit Points, Slots, Advancement | Characters, Advancements |

The Kits, the bestiary and the setting are not taken.

## Usage

```shell
composer require tilttek/rpg-data-boundless
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-boundless');

$system->attribute('willpower')->maximum;                   // 6
$system->dice('pool-p4')->notation;                         // "4d6>=5", the Hits of a Pool P4
$system->difficulty('position')->band('good')?->number;     // 4, the lowest face that is a Hit
$system->difficulty('enemy')->number('maximum', 'weak');    // 5 Hit Points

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

The records were read on 26 December 2026 from [Boundless Core Rules, version
1.4](https://farirpgs.com/boundless/game/rules). A web page is no file whose digest holds: the manifest names no
upstream file.

The material was adapted:

- a roll counts its Hits: a Pool P4 is `4d6>=5`, and a Fortune Roll of no die is `1d6=6`;
- a deadly enemy has no maximum, the page giving it none;
- the descriptions are short summaries written for this package, not the text of the page.

A French translation of version 1.0 exists, by Jo Sévigny, under the ORC License. It is not in this package, whose
records follow version 1.4.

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
