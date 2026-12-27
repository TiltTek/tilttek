# tilttek/rpg-data-dungeon-world

The rules of Dungeon World, the fantasy game of Sage LaTorra and Adam Koebel, that a tool reads as records — stats,
classes, moves, spells, equipment and monsters —, imported into the format of `tilttek/rpg-systems`, each record
carrying the source, the licence and the attribution of the material. The records are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Dungeon World (https://github.com/Sagelt/Dungeon-World), by Sage LaTorra and Adam Koebel. This work is licensed under the Creative Commons Attribution 3.0 Unported License. To view a copy of this license, visit http://creativecommons.org/licenses/by/3.0/ or send a letter to Creative Commons, 444 Castro Street, Suite 900, Mountain View, California, 94041, USA. This work includes material taken from the System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC and available at https://dnd.wizards.com/resources/systems-reference-document. The SRD 5.1 is licensed under the Creative Commons Attribution 4.0 International License available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays this attribution; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `dungeon-world`, version `2023`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `LICENSE` | The licence of the material |

| Records | File of the repository |
|---|---|
| 6 attributes, and the difficulty numbers `modifier` and `character` | `Character_Creation.xml` |
| 8 terms `basic-move.…`, 13 `special-move.…` | `Moves.xml` |
| 8 terms `class.…`, 192 `class-move.…`, and a dice expression `damage-…` for each class | The file of each class |
| 33 terms `cleric-spell.…`, 30 `wizard-spell.…` | `Cleric_Spells.xml`, `Wizard_Spells.xml` |
| 90 terms of equipment and services, with their tags: `weapon.…`, `armor.…`, `gear.…`, `poison.…`, `service.…`, `meal.…`, `transport.…`, `building.…`, `bribe.…`, `finery.…`, `hoard.…` | `Equipment.xml` |
| 39 terms `magic-item.…` | `Equipment.xml` |
| 154 terms `monster.…`, with their tags, attack, hit points and armor | `monster_settings/` |
| Dice expression `move`, `2d6`, and the difficulty numbers `move`: the lowest result of each band | `Playing_the_Game.xml` |

The texts of the moves, spells and monsters, the moves of the races, the alignments and the bonds are not taken.

## Usage

```shell
composer require tilttek/rpg-data-dungeon-world
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-dungeon-world');

$system->term('monster.ankheg')->names->in('en');          // "Ankheg"
$system->dice('damage-fighter')->notation;                 // "1d10"
$system->difficulty('move')->band('partial')?->number;     // 7
$system->difficulty('modifier')->band('plus-2')?->number;  // 16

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

The records are extracted from the XML files of the [authors' repository](https://github.com/Sagelt/Dungeon-World), at
commit `e67bd51c` of 28 February 2023. The manifest names each file, with its size and SHA-256 digest. The repository
has no numbered version: the version is the year of that commit. The rules are those of the first edition.

The material was adapted:

- the names, tags and figures are taken, and the figures are put in one line of description;
- a class move is named by its class and the levels at which it is chosen.

No free French translation by a named rights holder was found.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 3.0 Unported
licence](https://creativecommons.org/licenses/by/3.0/) (CC BY 3.0); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
