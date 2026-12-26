# Data packages of tilttek/rpg-systems

[Français](README.fr.md)

The open sources imported into the format of `tilttek/rpg-systems`, one data package per source and version, each
published as its own Composer package of the type `tilttek-rpg-data`, which `InstalledDataPackages` of
`tilttek/rpg-systems` loads. The packages live under `packages/`, like the other packages of the monorepo; this
directory keeps what they are built from — the extracts of the publishers' files and the scripts — and is not split.
The tests of `tilttek/rpg-systems` read every package back with the strict reader, and each package's own tests, under
its `tests/`, load it through `InstalledDataPackages` and check its records and its attribution; the Unit suite of the
monorepo runs them.

| Package | Source | Version | Licence | Upstream file |
|---|---|---|---|---|
| [`tilttek/rpg-data-srd-5.1`](../packages/rpg-data-srd-5.1/) | System Reference Document 5.1 | 5.1 | CC BY 4.0 | `SRD_CC_v5.1.pdf`, 3 158 713 bytes |
| [`tilttek/rpg-data-srd-5.2`](../packages/rpg-data-srd-5.2/) | System Reference Document 5.2.1 | 5.2.1 | CC BY 4.0 | `SRD_CC_v5.2.1.pdf`, 6 031 375 bytes |
| [`tilttek/rpg-data-fate-core`](../packages/rpg-data-fate-core/) | Fate Core System and Fate Accelerated Edition | 2013 | CC BY 3.0 | `CC-BY-SRDs.zip`, 920 452 bytes |
| [`tilttek/rpg-data-pf2e`](../packages/rpg-data-pf2e/) | Pathfinder Player Core and Pathfinder GM Core | 2023 | ORC | None: printed books |
| [`tilttek/rpg-data-24xx`](../packages/rpg-data-24xx/) | 24XX | 1.41 | CC BY 4.0 | `24XX SRD.txt`, 10 817 bytes |
| [`tilttek/rpg-data-boundless`](../packages/rpg-data-boundless/) | Boundless | 1.4 | ORC | None: a web page |
| [`tilttek/rpg-data-breathless`](../packages/rpg-data-breathless/) | Breathless | 2e | ORC | None: a web page |
| [`tilttek/rpg-data-charge`](../packages/rpg-data-charge/) | Charge | 1.2 | CC BY 4.0 | `charge-srd.md`, 40 254 bytes |
| [`tilttek/rpg-data-basic-roleplaying`](../packages/rpg-data-basic-roleplaying/) | Basic Roleplaying | 2023 | ORC | The ORC Content Document, a PDF |
| [`tilttek/rpg-data-dungeon-world`](../packages/rpg-data-dungeon-world/) | Dungeon World | 2023 | CC BY 3.0 | The XML files of the authors' repository |
| [`tilttek/rpg-data-firelights`](../packages/rpg-data-firelights/) | Firelights | 2026-12-26 | CC BY 4.0 | None: a web page |

The address, size and SHA-256 digest of each upstream file are in the package's manifest, `rpg-data.json`.

Besides the tables of its extract, a package holds the records its import profile states once for all, as the source
gives them: the named rolls, the rule variants and the difficulty numbers. The SRD 5.1 offers two rule variants and its
typical difficulty classes; the SRD 5.2.1 its typical difficulty classes and the XP budget of a combat encounter. No
source declares party roles.

## Pathfinder Second Edition

`ImportProfile::pathfinder2e()` reads material under the ORC licence (<https://paizo.com/orclicense>), and states its
rolls, variant rules and difficulty numbers itself. The publisher prints the rules under ORC in its books and
distributes no reference document as a file, so `tilttek/rpg-data-pf2e` holds those records alone, read against
Pathfinder Player Core and Pathfinder GM Core, and its manifest names no upstream file. Its extract,
`extracts/pf2e.json`, holds no table: only the ORC notice and the credits of the two books, which become the
attribution of every record. The package's README and `LICENSE` add the other notices the ORC License asks for: how to
credit the package, its Reserved Material — none of its own — and its Expressly Designated Licensed Material — none.
Only material the ORC License covers is taken: no proper noun, setting or other Reserved Material. Material under the
OGL 1.0a is refused, whatever the source.

## 24XX, Boundless, Breathless and Charge

The profiles of these small systems are in `tools/profiles.php`. Boundless and Breathless were read from a web page,
which is no file whose digest holds, so their manifests name no upstream file. 24XX and Charge were read from the text
file their authors offer on itch.io, whose address expires: their manifests name the page, the size and the digest.
Their extracts in `extracts/` are written by hand from the page or the file: the names and numbers of the rules, and
short descriptions written for the package. Neither their setting, nor their characters, nor their long texts are taken.
`php data/tools/build.php boundless` builds a package, and `php data/tools/build.php charge <charge-srd.md>` one whose
file is named.

24XX, Boundless and Breathless have a French translation of an older version: 1.3 for 24XX, 1.0 for the two others. That
of Charge was not found. The packages are in English until a translation of the same version is read.

## Basic Roleplaying, Dungeon World and Firelights

Their profiles are in `tools/profiles.php` too. The packages are in English: no free French translation of the same
version was found.

- **Basic Roleplaying** is read from the ORC Content Document, never from the older BRP System Reference Document, whose
  licence is another. Its extract, the names and figures of its tables, is written on macOS by
  `swift data/tools/pdf-text.swift <document.pdf> > <document.txt>`, then
  `php data/tools/extract-basic-roleplaying.php <document.txt> data/extracts/basic-roleplaying.json`.
- **Dungeon World** is extracted by `php data/tools/extract-dungeon-world.php <directory> data/extracts/dungeon-world.json`,
  where `<directory>` is the root of the authors' repository at the commit the manifest names. `php data/tools/build.php
  dungeon-world <directory>` writes the package and the digest of each file.
- **Firelights** is read from a web page, like Boundless and Breathless.

## Rebuilding a package

The upstream files are not kept here: they are downloaded from their publisher into a directory of their own, outside
this one, and read as untrusted data.

```shell
# 1. Download the upstream file named in the package's manifest and check its digest.
mkdir -p var/srd-upstream
curl -sSfL -o var/srd-upstream/SRD_CC_v5.2.1.pdf https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf
shasum -a 256 var/srd-upstream/SRD_CC_v5.2.1.pdf

# 2. Extract the tables the import profile reads, and the attribution statement, into data/extracts/.
php data/tools/extract.php srd-5.2 var/srd-upstream/SRD_CC_v5.2.1.pdf data/extracts/srd-5.2.json

# 3. Import the extract and write the package, which is read back with the strict reader.
php data/tools/build.php srd-5.2 var/srd-upstream/SRD_CC_v5.2.1.pdf
```

After a change of an import profile alone, `php data/tools/build.php srd-5.2` rebuilds the package from the same
extract and keeps the upstream files its manifest names. `php data/tools/build.php pf2e` builds the Pathfinder package,
which takes no upstream file.

`extract.php` needs `pdftotext` (Poppler) for the PDFs and the `zip` extension for the Fate archive. It looks every
record up by a name it expects and stops when a name is missing, found twice or gives no text, so that a changed
upstream file fails instead of giving a partial extract. It also stops when `pdftotext` gives more than 64 MB, 2,000
pages or 1,000,000 lines, or when an HTML file of the Fate archive has more than 500,000 tags. The extracts in
`extracts/` are kept so that a change of the script shows as a change of the records; each one is read against the
upstream file before its package is published.

`build.php` writes `system.json`, `rpg-data.json` and `ATTRIBUTION.txt` into `packages/rpg-data-<source>/`; the
`composer.json`, `README.md`, `LICENSE`, `CHANGELOG.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`,
`doc/` and `tests/` of a package are written by hand, each document with its stamped French mirror (`README.fr.md`,
`doc/fr/`…), as are its `phil-dev.php` and `composer-dependency-analyser.php`, which let `phil-dev check-packages`
install it on its own. With them, each package is split to its own repository like the other packages of the
monorepo: one repository, one Packagist entry and the version of its source each, under the licence of the material.
