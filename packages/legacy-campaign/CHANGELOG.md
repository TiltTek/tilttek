# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/legacy-campaign` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-26

### Added

- `Element` and `ElementStatus`: something a legacy campaign changes for good, in its box or in play from the start.
- `Sticker`: a permanent mark on an element, kept even once it is destroyed.
- `Occasion`: the date, member, session and note of a change, and the session a forgotten change was due in.
- `Condition` and `ConditionKind`: what opens an envelope — an element unlocked, destroyed or marked, a week of the
  calendar reached, all or any of several, three deep at most, or the game master's hand.
- `Envelope`: a label, a condition, a hidden text and the elements it unlocks.
- The content of an envelope takes the line breaks a browser sends: a `"\r\n"` is kept as `"\n"`.
- `ChangeKind` and `PermanentChange`: one line of the journal, numbered from 1, dated, with its cause.
- `LegacyCampaign`: add elements and envelopes; unlock, destroy and mark elements; open envelopes by hand; every
  envelope whose condition a change meets opened with what it unlocks, in cascade, appended at once.
- `LegacyCampaign::startNextWeek()`: a campaign calendar, advanced one week at a time, 1,000 at most, whose week the
  state, the sheet and the journal give.
- `CampaignState`: the campaign replayed from its journal.
- `Perspective`, `Sheet`, `SheetElement` and `EnvelopeView`: the campaign at a glance, the players seeing only what the
  table has seen and the outside of the envelopes still sealed; `export()`, its sheet and journal for `json_encode()`.
- `CampaignExport` and `LegacyCampaign::restore()`: a campaign brought back from the export of its game master, its
  journal replayed under the rules of the game first; `Condition::fromArray()`.
- `Contract\LegacyCampaignStoreInterface`, which never writes over an identifier, whose `append()` follows on from the
  last change kept and whose `restore()` keeps a campaign all or none, and `Store\InMemoryLegacyCampaignStore`.
- `Exception\LegacyCampaignExceptionInterface`, `Exception\InvalidLegacyCampaign`, `Exception\LegacyConflict`,
  `Exception\ElementNotFound` and `Exception\EnvelopeNotFound`.
- Two fuzz targets, `campaign` and `export`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
