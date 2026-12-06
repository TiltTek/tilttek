# tilttek/rpg-data-fate-core

The Fate Core System and Fate Accelerated Edition, imported into the format of `tilttek/rpg-systems`: the records a tool
reads — names, descriptions and rolls —, each carrying the source, the licence and the attribution statement of the
material.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Fate Core System and Fate Accelerated Edition (found at http://www.faterpg.com/), products of Evil Hat Productions, LLC, developed, authored, and edited by Leonard Balsera, Brian Engard, Jeremy Keller, Ryan Macklin, Mike Olson, Clark Valentine, Amanda Valentine, Fred Hicks, and Rob Donoghue, and licensed for our use under the Creative Commons Attribution 3.0 Unported license (http://creativecommons.org/licenses/by/3.0/).

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

A page that shows these records displays that statement; `AttributionRenderer` of `tilttek/rpg-systems` gives it for
the records a page shows, and `ATTRIBUTION.txt` holds it as text.

## Contents

| File | What it holds |
|---|---|
| `system.json` | The system `fate-core`, version `2013`, in the format `tilttek-rpg-systems/1` |
| `rpg-data.json` | The manifest: the source, its licence and attribution, the SHA-256 digest of `system.json` and the publisher's file it was imported from |
| `ATTRIBUTION.txt` | The attribution statement and its licence |
| `LICENSE` | The licence of the material |

| Records | From |
|---|---|
| 18 terms `skill.…` | The skills of Fate Core: the paragraphs under each skill's heading, before its actions |
| 6 terms `approach.…` | The approaches of Fate Accelerated, from "How to Do Stuff" |
| 11 terms `ladder.…`, `legendary` to `terrible`, each described by its rating | The ladder of Fate Core |
| 1 dice expression: `fate-roll`, `4dF` | The import profile |

## Usage

```shell
composer require tilttek/rpg-data-fate-core
```

The package's type is `tilttek-rpg-data`: `InstalledDataPackages` of `tilttek/rpg-systems` finds it among the packages
Composer installed and reads it with the strict reader, which checks every document against the digest of the manifest
and refuses a package changed after it was written.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-fate-core');   // the system "fate-core"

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
| Fate SRDs under CC BY, archive of HTML files | <https://fate-srd.com/downloads/CC-BY-SRDs.zip> | 920452 | `24b5bbdfed0a87ea17837428df72bf4e9a1784c1a8f3e683030e7ddee9ea2134` |

The material was adapted:

- the text was extracted from the HTML files of the publisher's archive, `Fate-Core-SRD-CC.html` and
  `Fate-Accelerated-SRD-CC.html`, its whitespace collapsed;
- a skill's description keeps the paragraphs before its actions ("Overcome:"), an approach's the text after its name.

Fate Core has no numbered version: the package's version, `2013`, is the year of the edition.

The tables were extracted by a script and every record was read against the publisher's file. A mistake in a record is
a bug of this package: please report it.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

The material is licensed under the
[Creative Commons Attribution 3.0 Unported](https://creativecommons.org/licenses/by/3.0/legalcode)
licence (`CC-BY-3.0`); see `LICENSE`.

The package, its tests included, is distributed under the same licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, for the packaging; a Tilttek project.
