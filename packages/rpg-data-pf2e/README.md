# tilttek/rpg-data-pf2e

The rules of Pathfinder Second Edition that a tool reads as numbers — the rolls, the variant rules and the difficulty
numbers —, imported into the format of `tilttek/rpg-systems` from material under the ORC License, each record
carrying the source, the licence and the ORC notice of the material.

## ORC Notice

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is licensed under the ORC License located at the Library of Congress at TX 9-307-067 and available online at various locations including https://paizo.com/orclicense and others. All warranties are disclaimed as set forth therein.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on the following Licensed Material: Pathfinder Player Core © 2023 Paizo Inc., Designed by Logan Bonner, Jason Bulmahn, Stephen Radney-MacFarland, and Mark Seifter. Authors: Alexander Augunas, Kate Baker, Logan Bonner, Jason Bulmahn, Carlos Cabrera, Calder CaDavid, James Case, Eleanor Ferron, Steven Hammond, Joan Hong, Vanessa Hoskins, James Jacobs, Jenny Jarzabski, Erik Keith, Dustin Knight, Lyz Liddell, Luis Loza, Patchen Mortimer, Dennis Muldoon, Stephen Radney-MacFarland, Mikhail Rekun, David N. Ross, Michael Sayre, Mark Seifter, Kendra Leigh Speedling, Mark Thompson, Clark Valentine, Andrew White, Landon Winkler, and Linda Zayas-Palmer. Pathfinder GM Core © 2023 Paizo Inc., Designed by Logan Bonner and Mark Seifter. Authors: Amirali Attar Olyaee, Logan Bonner, Creighton Broadhurst, Jason Bulmahn, James Case, Jesse Decker, Eleanor Ferron, Fabby Garza Marroquín, Jaym Gates, Matthew Goetz, James Jacobs, Brian R. James, Jenny Jarzabski, Dustin Knight, Jason LeMaitre, Lyz Liddell, Luis Loza, Ron Lundeen, Stephen Radney-MacFarland, David N. Ross, Michael Sayre, Mark Seifter, Owen K.C. Stephens, Amber Stewart, Clark Valentine, Landon Winkler, and Linda Zayas-Palmer.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-pf2e © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays the notice; `AttributionRenderer` of `tilttek/rpg-systems` gives it for the
records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Reserved Material

This package holds no Reserved Material of its own. Pathfinder and Paizo are trademarks of Paizo Inc. and are not
licensed under the ORC License; they are named only to identify the source of the material, and their use implies no
connection with, sponsorship by or endorsement from Paizo Inc.

## Expressly Designated Licensed Material

None.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `pf2e`, version `2023`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and ORC notice, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The ORC notice and attribution, and the licence |
| `LICENSE` | The notices the ORC License asks for, and where its text is |

| Records | From |
|---|---|
| 3 dice expressions: `check` `1d20`, `fortune` `2d20kh1`, `misfortune` `2d20kl1` | Pathfinder Player Core: the check, and the fortune and misfortune effects, which roll twice and keep the higher or the lower result |
| 4 rule variants: `automatic-bonus-progression`, `dual-class`, `free-archetype`, `proficiency-without-level` | Pathfinder GM Core: the variant rules of those names |
| Difficulty numbers `simple`, method `check`: `untrained` 10, `trained` 15, `expert` 20, `master` 30, `legendary` 40 | Pathfinder GM Core: the simple DCs |
| Difficulty numbers `level`, method `level-dc`: the DC of each level from 0 (14) to 25 (50), and the adjustments from `incredibly-easy` (−10) to `incredibly-hard` (+10) | Pathfinder GM Core: the DCs by level and the difficulty adjustments |
| Difficulty numbers `encounter`, method `level`: the bands `trivial` to `extreme`, the XP budget of a party of four (40 to 160), the adjustment of each character more or less (10 to 40), and the XP of a creature from four levels under the party's (10) to four above (160) | Pathfinder GM Core: the encounter budget and the creature XP |

The package holds no attribute and no term: the names and descriptions of the attributes, skills, conditions and
traits are read from a source by the import profile of `tilttek/rpg-systems`, which a package of this name does not
claim. No party role is declared.

## Usage

```shell
composer require tilttek/rpg-data-pf2e
```

The package's type is `tilttek-rpg-data`: `InstalledDataPackages` of `tilttek/rpg-systems` finds it among the packages
Composer installed and reads it with the strict reader, which checks every document against the digest of the manifest
and refuses a package changed after it was written.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-pf2e');   // the system "pf2e"

$encounter = $system->difficulty('encounter');
$budget = $encounter->number('budgets', 'moderate');                   // 80, for a party of four

echo new AttributionRenderer()->html($system);
```

## Documentation

| Document | What it covers |
|---|---|
| [Usage](doc/usage.md) | Loading the system, reading its numbers, showing its records with the ORC notice, and testing the code that reads it. |
| [Extension points](doc/extension-points.md) | What an application lays over the records. |

## Requirements

`tilttek/rpg-systems` 0.1, which reads the package, and Composer 2.2 or later.

## Source and changes

The publisher prints the rules under the ORC License in its books and distributes no reference document as a file:
the manifest names no upstream file. The records are those the import profile `ImportProfile::pathfinder2e()` of
`tilttek/rpg-systems` states, each read against the book the table above names. Only material the ORC License covers
is taken — rolls, rules and numbers, and the names of the rules —; no proper noun, setting, character or other element
of Reserved Material is.

The material was adapted:

- the rolls are written in the dice notation of `tilttek/dice`: a fortune effect is `2d20kh1`, a misfortune effect
  `2d20kl1`;
- the DCs by level are a list indexed by level, from level 0;
- the encounter budget is written as numbers by band, the cost of a creature keyed by its level minus the party's.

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
