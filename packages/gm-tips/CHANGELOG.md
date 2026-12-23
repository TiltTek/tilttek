# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/gm-tips` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `Tip`, `Source`, `Tag` and `Moment`: a piece of advice with its title, its plain-text advice of 4 KiB at most, the
  situations it answers as slug tags, the moments of the session it fits, none for any, and the works it draws on,
  with an http or https link at most; thirteen built-in tags.
- `TipBook`: the tips by identifier, in the order first added; `with()` replaces a tip at its place, `merge()`,
  `without()`, `get()`, `has()`, `tags()`.
- `Situation`, `Advisor` and `Advice`: the moment and the 1 to 16 tags the game master faces; the tips that fit the
  moment and share a tag, those that share more first, the order among equals drawn from a seed, the tips already shown
  left out, 1 to 50 at most; each with the tags it was picked for; a fuzz target.
- `BuiltInTips`: seventeen tips in English and in French, written in their own words with their sources cited
  and linked; `forLocale()`.
- `Exception\GmTipsExceptionInterface`, `Exception\InvalidTip` and `Exception\UnknownTip`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
