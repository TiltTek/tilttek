# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/rpg-data-pf2e` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.1.4-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-08

### Added

- The system `pf2e`, version `2023`, in the format `tilttek-rpg-systems/1` of `tilttek/rpg-systems`: the 3 dice
  expressions of Pathfinder Player Core and the 4 rule variants and 3 sets of difficulty numbers of Pathfinder GM Core
  — the simple DCs, the DCs by level with their adjustments, and the encounter budget —, material under the ORC
  License, each record carrying the source, the licence and the ORC notice.
- `rpg-data.json`, the manifest in the format `tilttek-rpg-data/1`: the source, its licence and ORC notice, and the
  SHA-256 digest of `system.json`, so that `DataPackageReader` refuses a package changed after it was written; it
  names no upstream file, the publisher distributing no reference document as a file.
- `ATTRIBUTION.txt`, `LICENSE` and the README: the ORC notice, the attribution of the books, how to credit this
  package, the Reserved Material notice and the Expressly Designated Licensed Material notice the ORC License asks
  for.
- The Composer type `tilttek-rpg-data`, by which `InstalledDataPackages` of `tilttek/rpg-systems` loads the package
  among those Composer installed, and the licence identifier `LicenseRef-ORC`; the package installs on its own,
  `tilttek/rpg-systems` at its development version.
- Tests that load the package through `InstalledDataPackages` and check its records against the import profile, its
  manifest, the notices of `ATTRIBUTION.txt`, `LICENSE` and the README, the holder of the packaging and its
  installation on its own.
- The documentation in `doc/`: usage and extension points.
