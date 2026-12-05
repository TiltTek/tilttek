# Contributing

[Français](CONTRIBUTING.fr.md)

This package is one of the open `tilttek/*` packages of Tilttek. It is developed in the
[Tilttek monorepo](https://github.com/TiltTek/tilttek), which follows the rules of the `phil/*` packages of
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), and its own repository
is a read-only copy split from it: **open issues and pull requests on the monorepo**, not on the split repository.

## Reporting a mistake

A record that differs from the books it comes from is a bug of this package. Give the key of the record, what it holds,
and what the book says, with its title, page or heading. The books are named in the attribution of `rpg-data.json`.

A security vulnerability is not a bug report: follow the [security policy](SECURITY.md) instead.

## Proposing a change

The records are not edited by hand. `system.json`, `rpg-data.json` and `ATTRIBUTION.txt` are written by the build
script of the monorepo from the import profile of `tilttek/rpg-systems` and the ORC notice of its extract; a change
goes to the profile, and the package is rebuilt and read back with the strict reader of `tilttek/rpg-systems`. Only
material the ORC License covers is taken: game rules, numbers and the names of rules, never a proper noun, a setting
or another element of Reserved Material. A pull request is merged when every check of the monorepo passes.

## Licence

The material of this package is licensed under the ORC License (ORC), as its [LICENSE](LICENSE) states. By
contributing, you agree to license your contribution under the same licence.

## Code of conduct

Everyone taking part follows the [code of conduct](CODE_OF_CONDUCT.md).
