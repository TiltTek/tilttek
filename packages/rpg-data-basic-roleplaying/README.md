# tilttek/rpg-data-basic-roleplaying

The rules of Basic Roleplaying: Universal Game Engine, the percentile system of Chaosium Inc., that a tool reads as
records — characteristics, skills, professions, powers, weapons and armor —, imported into the format of
`tilttek/rpg-systems`, each record carrying the source, the licence and the attribution of the material. The records
are in English.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on the following Licensed Material: "Basic Roleplaying: Universal Game Engine," copyright © 2024 Chaosium Inc., by Jason Durall and Steve Perrin. Powered by BRP. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.chaosium.com/orclicense, www.azoralaw.com/orclicense, www.gencon.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-basic-roleplaying © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays this attribution; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

The year is the one of the sample attribution the publisher gives on its [ORC License
page](https://www.chaosium.com/orclicense/); the document itself bears 2023.

### The “Powered by BRP” logo

![Powered by Basic Roleplaying, Chaosium](logo/powered-by-brp.png)

The publisher asks for the credit “Powered by BRP” as this logo, given on the same page. The attribution carries it as
text, and `logo/powered-by-brp.png` is the image, unchanged, as [the
publisher's site](https://cdn11.bigcommerce.com/s-9zhx02uo/product_images/uploaded_images/powered-by-brp.png) gave it on
26 December 2026: 160 × 160 pixels, 4 668 bytes, SHA-256
`f72dbb47b2ff76480c4780245f207ed1227af243b5f41e95acc9bcd21b5529a8`.

**The logo is under neither the MIT licence nor the ORC License: it remains the property of Chaosium Inc.**, which
reserves its artwork and its trademarks. It is here only to give the credit the publisher asks for; do not alter it, and
ask the publisher before any other use.

## Reserved Material

This package holds no Reserved Material of its own. The publisher reserves its artwork, illustrations and graphic
design, and its trademarks, including Call of Cthulhu, Chaosium, Fantasy World, Futureworld, Pendragon, RuneQuest and
Superworld: none names a record. Chaosium Inc. and Basic Roleplaying are named only to identify the source of the
material, which implies no connection with, sponsorship by or endorsement from Chaosium Inc.

## Expressly Designated Licensed Material

None.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `basic-roleplaying`, version `2023`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, and the SHA-256 digest of `system.json` |
| `ATTRIBUTION.txt` | The attribution and the licence |
| `logo/powered-by-brp.png` | The logo of the credit, property of Chaosium Inc., outside the licence of the package |
| `LICENSE` | The licence of the material and the notices the ORC License asks for |

| Records | Chapter of the document |
|---|---|
| 7 attributes, and 6 terms `characteristic-roll.…` | 2. Characters |
| 44 terms `profession.…` | 2. Characters |
| 6 terms `skill-category.…`, 57 `skill.…`, and the difficulty numbers `skill-base-chance` of the 39 skills whose base chance is one number | 3. Skills |
| 30 terms `magic-spell.…`, 30 `mutation.…`, 21 `psychic-ability.…`, 45 `sorcery-spell.…`, 34 `superpower.…` | 4. Powers |
| 12 terms `weapon.…`, the primitive melee weapons, and 14 `armor.…`, the ancient and medieval armor | 8. Equipment |
| 3 dice expressions: `skill` `1d100`, `characteristic` `3d6`, `size-and-intelligence` `2d6+6` | 2. Characters, 3. Skills |
| Difficulty numbers `skill-rating`, `success` and `damage-modifier`, method `strength-plus-size`: the lowest total of each modifier | 1. Introduction, 2. Characters, 3. Skills |

The other weapons, the vehicles, the creatures, the optional rules and the descriptions of the powers are not taken.

## Usage

```shell
composer require tilttek/rpg-data-basic-roleplaying
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-basic-roleplaying');

$system->term('skill.climb')->names->in('en');                      // "Climb"
$system->dice('size-and-intelligence')->notation;                   // "2d6+6"
$system->difficulty('skill-base-chance')->number('climb');          // 40
$system->difficulty('damage-modifier')->band('plus-1d4')?->number;  // 25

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

The records were read from the [Basic Roleplaying ORC Content
Document](https://www.chaosium.com/content/orclicense/BasicRoleplaying-ORC-Content-Document.pdf), whose size and
SHA-256 digest are in the manifest, never from the older BRP System Reference Document, which has another licence. The
document has no numbered version: the version is the year of its copyright notice.

The material was adapted:

- a skill, a spell or a piece of armor is one record, and its figures are one line of description;
- the names of weapons and armor are put in the order of speech: Hand Axe, not Axe, Hand;
- the descriptions are written for this package, not the text of the document.

The French translation found is that of the older System Reference Document, under another licence: it is not used.

A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [ORC License](https://paizo.com/orclicense), registered with the United States
Copyright Office at TX 9-307-067; see `LICENSE`. Its Composer licence identifier is `LicenseRef-ORC`, the ORC License
having no SPDX identifier.

The package, its tests included, is distributed under the same licence, except the “Powered by BRP” logo, which remains
the property of Chaosium Inc. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
