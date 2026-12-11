# tilttek/rpg-data-srd-5.2

The System Reference Document 5.2.1, imported into the format of `tilttek/rpg-systems`: the records a tool reads —
names, descriptions, rolls and difficulty numbers —, each carrying the source, the licence and the attribution statement
of the material.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work includes material from the System Reference Document 5.2.1 (“SRD 5.2.1”) by Wizards of the Coast LLC, available at https://www.dndbeyond.com/srd. The SRD 5.2.1 is licensed under the Creative Commons Attribution 4.0 International License, available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays that statement; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `srd-5.2`, version `5.2.1`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, the SHA-256 digest of `system.json` and the publisher's file it was imported from |
| `ATTRIBUTION.txt` | The attribution statement and its licence |
| `LICENSE` | The licence of the material |

| Records | From |
|---|---|
| 6 attributes, `str` to `cha`, from 1 to 30 | The Ability Descriptions table: what each ability measures |
| 18 terms `skill.…` | The Skills table: the example uses of each skill |
| 15 terms `condition.…` | The "[Condition]" entries of the "Rules Glossary" |
| 13 terms `damage-type.…` | The Damage Types table of the glossary: examples of each type |
| 8 terms `magic-school.…` | The Schools of Magic table: the typical effects of each school |
| 3 dice expressions: `d20-test`, `advantage`, `disadvantage` | The import profile |
| Difficulty numbers `check`, method `check`: 6 bands from `very-easy` (5) to `nearly-impossible` (30) | The import profile: the Typical Difficulty Classes table |
| Difficulty numbers `encounter`, method `budget`: bands `low`, `moderate`, `high`; `budgets` by character level 1 to 20 and `costs` by challenge rating 0 to 30 | The import profile: the XP Budget per Character table of "Combat Encounters" and the XP of each challenge rating; 10 XP for challenge 0 |

## Usage

```shell
composer require tilttek/rpg-data-srd-5.2
```

The package's type is `tilttek-rpg-data`: `InstalledDataPackages` of `tilttek/rpg-systems` finds it among the packages
Composer installed and reads it with the strict reader, which checks every document against the digest of the manifest
and refuses a package changed after it was written.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-srd-5.2');   // the system "srd-5.2"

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
| SRD 5.2.1, English | <https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf> | 6031375 | `8974902d109d6e63672d7c490bde9ccf052410503d9cfa768237154fbc5e3d87` |

The material was adapted:

- the text was extracted from the PDF, column by column, and its lines joined into paragraphs; the running headers
  and page numbers are left out;
- each effect of a condition ("Can’t See.") starts a paragraph of its own;
- the tables are read row by row: the first column gives the record's name, the second its description.

The tables were extracted by a script and every record was read against the publisher's file; the records the import
profile states — the rolls and the difficulty numbers — are read against the same file. The source declares no party
role. A mistake in a record is a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) licence (`CC-BY-4.0`); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
