# tilttek/rpg-data-srd-5.1

The System Reference Document 5.1, imported into the format of `tilttek/rpg-systems`: the records a tool reads — names,
descriptions, rolls and difficulty numbers —, each carrying the source, the licence and the attribution statement of the
material.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work includes material taken from the System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC and available at https://dnd.wizards.com/resources/systems-reference-document. The SRD 5.1 is licensed under the Creative Commons Attribution 4.0 International License available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays that statement; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `srd-5.1`, version `5.1`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, the SHA-256 digest of `system.json` and the publisher's file it was imported from |
| `ATTRIBUTION.txt` | The attribution statement and its licence |
| `LICENSE` | The licence of the material |

| Records | From |
|---|---|
| 6 attributes, `str` to `cha`, from 1 to 30 | The paragraph that opens each ability in "Using Ability Scores" |
| 18 terms `skill.…` | The skill's entry among its ability's checks |
| 15 terms `condition.…` | "Appendix PH-A: Conditions" |
| 13 terms `damage-type.…` | "Damage Types" in "Combat" |
| 8 terms `magic-school.…` | "The Schools of Magic" in "Spellcasting" |
| 3 dice expressions: `d20-roll`, `advantage`, `disadvantage` | The import profile |
| 2 rule variants: `encumbrance`, `skills-with-different-abilities` | The import profile: the "Variant: Encumbrance" and "Variant: Skills with Different Abilities" rules |
| Difficulty numbers `check`, method `check`: 6 bands from `very-easy` (5) to `nearly-impossible` (30) | The import profile: the Typical Difficulty Classes table |

## Usage

```shell
composer require tilttek/rpg-data-srd-5.1
```

The package's type is `tilttek-rpg-data`: `InstalledDataPackages` of `tilttek/rpg-systems` finds it among the packages
Composer installed and reads it with the strict reader, which checks every document against the digest of the manifest
and refuses a package changed after it was written.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-srd-5.1');   // the system "srd-5.1"

echo new AttributionRenderer()->html($system);
```

## Documentation

| Document | What it covers |
|---|---|
| [Usage](doc/usage.md) | Loading the system, showing its records with their attribution, and testing the code that reads it. |
| [Extension points](doc/extension-points.md) | What an application lays over the records. |

## Requirements

`tilttek/rpg-systems` 0.1, which reads the package, and Composer 2.2 or later.

## Source and changes

The records were imported from the publisher's file:

| File | Address | Bytes | SHA-256 |
|---|---|---|---|
| SRD 5.1, English | <https://media.dndbeyond.com/compendium-images/srd/5.1/SRD_CC_v5.1.pdf> | 3158713 | `2504d2a0abb0a4d491a939be4f17910a2dde0312570ab8d208080225ccf0a1f0` |

The material was adapted:

- the text was extracted from the PDF and its lines joined into paragraphs; the hyphens the PDF writes as several
  characters are written as one, and the running headers and page numbers are left out;
- the table of the levels of exhaustion is written as one paragraph per level: "Level 1: Disadvantage on ability
  checks";
- a skill's or a damage type's description starts after its run-in heading ("Athletics. ").

The tables were extracted by a script and every record was read against the publisher's file; the records the import
profile states — the rolls and the rule variants and the difficulty classes — are read against the same file. The source
declares no party role. A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) licence (`CC-BY-4.0`); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
