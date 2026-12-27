# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/polyglot` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `Message::withKnownWords()`: words or expressions everyone gets, such as a proper name or a well-known cry, shown in
  the message and in its translations at any proficiency, without changing which other words are drawn.
- `Language::relatedTo()` and `LanguageSkills::comprehension()`: related languages; understanding or reading one gives a
  share of that proficiency in the other, one way, and never the speaking nor the writing of it.

## 0.1.0-alpha - 2026-12-26

### Added

- `Language` and `Script`: a language of the game world and the script it is usually written with, or none; a writing
  system apart from its languages, with a transliteration into the letters of the table, the longest sequence first.
- `Skill` and `LanguageSkills`: speaking, understanding, reading and writing, each a proficiency of 0 to 100 by
  language, and the scripts known; `canSpeak()`, `canWrite()` with the script, `combinedWith()` for the skills a spell
  or an interpreter lends for a scene, at the higher proficiency.
- `Medium` and `Message`: a message spoken or written, 64 KiB at most, with the seed of its draw, its original wording
  and its translations, reached the same way.
- `Interpreter`, `Comprehension` and `Understanding`: what each character gets of a message — every word, some words
  drawn from the seed and the place of each word below the proficiency, the sounds of the original wording heard or
  transliterated, or nothing; the best version read, the message on a tie; `understandAll()` for a whole audience; a
  fuzz target and a benchmark.
- `Obscurer` and `GlyphObscurer`: what stands in place of a word, or of a run of symbols or emoji, not understood, never
  the word.
- `Exception\PolyglotExceptionInterface` and `Exception\InvalidLanguage`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
