# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/rpg-data-srd-5.2` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.2-alpha.

### Fixed

- The French contribution guide names the licence of the material, CC BY 4.0, and no longer CC BY 3.0.

## Unreleased

The next version is 0.1.1-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-08

### Added

- The system `srd-5.2`, version `5.2.1`, imported from the System Reference Document 5.2.1 into the format
  `tilttek-rpg-systems/1` of `tilttek/rpg-systems`: 6 attributes, 18 skills, 15 conditions, 13 damage types, 8 schools
  of magic, 3 dice expressions and the difficulty numbers `check` and `encounter`, each record carrying the source, the
  licence and the attribution statement of the material.
- `rpg-data.json`, the manifest in the format `tilttek-rpg-data/1`: the source, its licence and attribution, the
  SHA-256 digest of `system.json`, and the address, size and digest of the publisher's file the records were imported
  from, so that `DataPackageReader` refuses a package changed after it was written.
- `ATTRIBUTION.txt` and `LICENSE`: the attribution statement a page that shows the records displays, and the
  CC BY 4.0 licence of the material, which covers the packaging as well and names its holder.
- The Composer type `tilttek-rpg-data`, by which `InstalledDataPackages` of `tilttek/rpg-systems` loads the package
  among those Composer installed; the package installs on its own, `tilttek/rpg-systems` at its development version.
- Tests that load the package through `InstalledDataPackages` and check its records, its manifest, the publisher's
  file it names, the attribution of `ATTRIBUTION.txt`, `LICENSE` and the README, the holder of the packaging and its
  installation on its own.
- The documentation in `doc/`: usage and extension points.
