# Contributing

[Français](CONTRIBUTING.fr.md)

This package is one of the open `tilttek/*` packages of Tilttek. It is developed in the
[Tilttek monorepo](https://github.com/TiltTek/tilttek), which follows the rules of the `phil/*` packages of
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), and its own repository
is a read-only copy split from it: **open issues and pull requests on the monorepo**, not on the split repository.

## Reporting a mistake

A record that differs from the file it comes from is a bug of this package. Give the key of the record, what it holds,
and what the file says, with its section. The address and the digest of the file are in `rpg-data.json`.

A security vulnerability is not a bug report: follow the [security policy](SECURITY.md) instead.

## Proposing a change

The records are not edited by hand. `system.json`, `rpg-data.json` and `ATTRIBUTION.txt` are written by the build
script of the monorepo from the extract of the file and its import profile, under `data/`; a change goes to one of
them, and the package is rebuilt and read back with the strict reader of `tilttek/rpg-systems`. A pull request is
merged when every check of the monorepo passes.

## Licence

The material of this package is licensed under the Creative Commons Attribution 4.0 International licence (CC BY 4.0),
as its [LICENSE](LICENSE) states. By contributing, you agree to license your contribution under the same licence.

## Code of conduct

Everyone taking part follows the [code of conduct](CODE_OF_CONDUCT.md).
