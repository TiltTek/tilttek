# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/minis-tracker` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-11

### Added

- `Stage`: the five stages of a model, from its sprue to its base.
- `Progress`: the models at each stage, the share painted and the share of the work done.
- `Miniature`: models bought together, where each stands, their army and recipes by identifier, whether shared.
- `Photo`: a photo of a miniature at a stage, where the application keeps it and who took it.
- `StageChange`: models moved from one stage to another on a day, and the models it brings to a stage.
- `MinisTracker`: add, move forward or back, link, share and remove miniatures, their owner only; add and remove
  photos; read a collection as the owner or another member may, its progress, its history and the models brought to a
  stage in a month.
- `Contract\MinisStoreInterface`, which saves a miniature only over the revision it was read at, and
  `Store\InMemoryMinisStore`.
- `Exception\MinisExceptionInterface`, `Exception\InvalidMiniature`, `Exception\MinisConflict`,
  `Exception\NotAllowed`, `Exception\MiniatureNotFound` and `Exception\PhotoNotFound`.
- A fuzz target, `collection`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
