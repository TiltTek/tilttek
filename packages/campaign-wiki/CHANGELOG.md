# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/campaign-wiki` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.2-alpha.

### Security

- The `WikiRefused` raised for a name another page holds no longer gives that page's identifier: the caller learned
  the identifier of a secret page by trying one of its names (audit T-80).
- The `WikiRefused` raised for a name another page holds, and the store's `WikiConflict` for a name taken meanwhile,
  say only that the name is unavailable — `The name "…" is unavailable in the campaign.` —, no longer that another page
  of the campaign holds it, which may be a secret one. Names stay unique in the whole campaign, secret pages included
  (follows audit T-80).

## 0.1.1-alpha - 2026-12-16

### Security

- Requires `tilttek/player-knowledge` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-08

### Added

- `Page` and `PageKind`: a page of a campaign with a title and up to 16 other names of 1 to 150 characters, unique in
  the campaign and compared by their NFKC, case-folded key, what it describes — person, place, faction, item, lore,
  event or other —, up to 200 blocks and the secret that hides it, kept at a version.
- `Block`: a text of 1 to 20 000 characters of UTF-8, its mentions and the secret that hides it.
- `Mentions` and `Mention`: `[[Name]]` and `[[Name|text shown]]` read in one pass without backtracking, up to 200 a
  block; what is not a mention stays text.
- `Appearance`: where a page appears outside the wiki — a session, a handout, a summary —, by kind and reference,
  optionally behind a secret.
- `Wiki`: up to 10 000 pages a campaign created, renamed, written, hidden and removed with their appearances; each
  change made on a version, a page changed meanwhile refused; a name another page holds refused; a secret checked as
  one of the campaign through `tilttek/player-knowledge`; up to 1 000 appearances a page noted and taken back; a change
  that changes nothing keeps and tells nothing; no state kept between calls.
- Reading for one reader through a `KnowledgeSnapshot`: `read()`, `index()`, `resolve()`, `mentionedIn()`,
  `appearances()` and `export()`; a secret page answers as a missing one; a mention is a link to a page the reader
  sees, a name no page holds for the game master, plain text otherwise.
- `PageView`, `BlockView`, `Segment`, `SegmentKind` and `PageLink`: a page as one reader sees it, and its arrays for a
  JSON export.
- `Export\MarkdownExport`: the pages a reader sees as one Markdown document, with internal links and escaped names.
- The events `PageCreated`, `PageChanged`, `PageRemoved`, `AppearanceAdded` and `AppearanceRemoved`, by identifiers
  only, told once to a `Contract\WikiObserverInterface`.
- `Contract\WikiStoreInterface`, pages kept at a version with unique name keys, and `Store\InMemoryWikiStore` for
  tests, its names and mentions indexed.
- The exceptions `InvalidWiki`, `WikiRefused`, `PageNotFound` and `WikiConflict`, under
  `CampaignWikiExceptionInterface`.
- A fuzz target of the mentions, and a benchmark of a page read, of "mentioned in" and of a long block.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
