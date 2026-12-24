# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/rpg-data-fate-core` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.1.4-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-08

### Added

- The system `fate-core`, version `2013`, imported from the Fate Core System and Fate Accelerated Edition into the
  format `tilttek-rpg-systems/1` of `tilttek/rpg-systems`: 18 skills, the 6 approaches of Fate Accelerated, the 11 steps
  of the ladder and 1 dice expression, each record carrying the source, the licence and the attribution statement of the
  material.
- `rpg-data.json`, the manifest in the format `tilttek-rpg-data/1`: the source, its licence and attribution, the
  SHA-256 digest of `system.json`, and the address, size and digest of the publisher's file the records were imported
  from, so that `DataPackageReader` refuses a package changed after it was written.
- `ATTRIBUTION.txt` and `LICENSE`: the attribution statement a page that shows the records displays, and the
  CC BY 3.0 licence of the material, which covers the packaging as well and names its holder.
- The Composer type `tilttek-rpg-data`, by which `InstalledDataPackages` of `tilttek/rpg-systems` loads the package
  among those Composer installed; the package installs on its own, `tilttek/rpg-systems` at its development version.
- Tests that load the package through `InstalledDataPackages` and check its records, its manifest, the publisher's
  file it names, the attribution of `ATTRIBUTION.txt`, `LICENSE` and the README, the holder of the packaging and its
  installation on its own.
- The documentation in `doc/`: usage and extension points.
