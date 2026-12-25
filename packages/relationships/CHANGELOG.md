# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/relationships` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `Party` and `PartyKind`: a character or an NPC of a campaign, with the secrets of tilttek/player-knowledge that hide
  it; `updateParty()` refuses one saved from a page read before another writer changed it, by its `version`.
- `Direction`, `Attitude`, `Change` and `Relationship`: a link, one-way or mutual, with a label and a standing from -3
  to +3, and every change since it began, dated, with its member, its session and its note; `attitudeAt()` reads the
  attitude at a moment, and `fromHistory()` reads a kept link back.
- `Relationships`: add, update and remove a party, its links going with it; begin, change and end a link, two parties
  holding one mutual link or one one-way link each way round; `replaceSecrets()` hides or shows a link after its start,
  its history kept; `attitude()` what one party feels toward another; 2,000 parties per campaign.
- `Visibility`: a party seen once every one of its secrets is known; a link seen at the most restricted level of its
  two ends, and its own secrets.
- `Relationships::explore()`, `Graph` and `Edge`: the graph around a party, one to three links deep, as one reader may
  see it, now or at a moment, 200 parties at most; the elements of a Cytoscape.js graph; a fuzz target.
- `Relationships::exploreCampaign()`: the graph of every link of a campaign, with no party to start from, hidden from a
  reader as in `explore()`; 200 parties by default, 2,000 at most. `Graph::$root` is then null.
- `Contract\RelationshipStoreInterface` and `Store\InMemoryRelationshipStore`: a change that does not follow the history
  kept, a second link between two parties, or a link whose end was removed meanwhile is refused, so that two writers at
  once lose no change of a link.
- `Exception\RelationshipsExceptionInterface`, `Exception\InvalidRelationship`, `Exception\RelationshipConflict`,
  `Exception\PartyNotFound` and `Exception\RelationshipNotFound`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
