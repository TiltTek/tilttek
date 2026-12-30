# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/game-catalog` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.3-alpha.

### Fixed

- `Import\CollectionReader` took the rows after a quote never closed for the text of its cell, without an error: a
  synchronized import then moved those games to previously owned, and withdrew them from trade. The file is refused with
  `InvalidCollectionFile`, which names the line of the quote.
- A row whose quoted cell is followed by text is left out with its reason: a quote left open and closed by that of a later
  row took in the rows between them. A synchronized import removes nothing when a row is left out.

## 0.1.2-alpha - 2026-12-29

### Fixed

- `Import\CollectionReader` read a file whose lines end with a carriage return alone, as some spreadsheets write it, as
  a header without rows, and without an error: a synchronized import then moved the whole collection to previously
  owned. A file that mixes its line ends no longer loses rows either.
- A status is also `y`, `oui`, `o`, `n` or `non`: the rows of a collection filled in French were refused one by one.
- A row that stops before the last column read is left out with its reason, instead of being read as if the missing
  statuses were no; so is a row with something beyond the last column of the header.
- A game on two rows is no longer an error: a member may own two copies of it, and that error held back the
  synchronization of the whole collection. `Import\CollectionImporter` makes one item of the rows of a game, with every
  status they give, the highest priority and the most plays, where it kept the first row alone. A game sold in one copy
  and owned in another is owned.
- `CollectionImport::$unmatched` and `$otherKinds` name each identifier once.

## 0.1.1-alpha - 2026-12-26

### Security

- `Import\CollectionReader` made every cell of a row before counting them: a file of 2 MiB made of one row of delimiters
  took tens of megabytes. The cells are counted first, and a row or a header with too many is refused, or left out,
  without being made.

## 0.1.0-alpha - 2026-11-27

### Added

- `Details`: what an entry says of a game as its publisher states it — name, `EntryType`, `GameKind`, game system,
  publishers, designers, year, numbers of players, playing time, minimum age, languages as BCP 47 tags, levels of a
  scenario, `LanguageDependence`, description and cover —, each field within its bounds, compared and merged by `Field`.
- `Entry` and `Origin`: an entry entered by hand or sent by a source under its key, with the values of its source and,
  beside them, the fields the administration corrected, which the source sending the entry again leaves in place; at
  most 500 errata, and hidden or shown.
- `ExternalId` and `IdentifierScheme`: the identifier of a game in BoardGameGeek, RPGGeek or Wikidata, and the link to
  its page; nothing else of those databases is kept.
- `Gtin`: the barcode of a box, of 8, 12, 13 or 14 digits, its check digit verified, kept as 14 digits.
- `Erratum`, `Link` and `LinkType`: errata in the order they were published, and links between entries — the
  relationship types of OpenTabletop, with `edition_of` and `translation_of`.
- `Catalog`: entries added by hand and synchronized from the sources that feed the catalogue, with `feed()` bounded;
  identifiers held by one entry each; errata published with the observer told; links, at most 200 per entry; barcodes
  given to an entry, and `identify()`, which finds a scanned box locally, else through a `Contract\BarcodeResolver`
  once; hiding; the page of a game as a `Sheet`; the history as `Change` lines.
- `Corrections`: a correction proposed on any field, at most 20 waiting per member; accepted with `CorrectionConflict`
  when a field it changes was changed on the entry since, unless forced; refused with a note; a corrected field
  returned to the value of its source.
- `Ballot`, `Polls`, `PollResults` and `PlayerCountResult`: one ballot per member and entry, with a rating of 1 to 5
  and one of the three `PlayerCountChoice` for each number of players, the weight, the minimum age and the dependence
  on language; counted in whole hundredths — the numbers of players rated 4.00 and 3.00 or more, those chosen best or
  recommended by most members, the average weight, the median age, the dependence most voted.
- `Reviews`: the games played and run by the author of a review, read from a `Contract\PlayHistory` and frozen in the
  `Contract\ReviewSystem` of the application.
- `Import\CollectionReader`, `Import\Columns` and `Import\Limits`: a collection file in CSV read within bounds of
  size, rows, columns and cells, the columns of an export of BoardGameGeek or RPGGeek given by
  `Columns::geekExport()`, a row that cannot be read reported with its line.
- `Import\CollectionImporter`: the games of the file found in the catalogue by identifier, the role-playing games
  unless other kinds are given, the identifiers the catalogue does not hold returned for the member.
- `Contract\CatalogStore` and `Store\InMemoryCatalogStore` for tests; `Contract\EntrySource`,
  `Contract\BarcodeResolver`, `Contract\CatalogObserver`, `Contract\PlayHistory` and `Contract\ReviewSystem`.
- The documentation in `doc/`, one file per topic, indexed by the README; unit and integration tests, and a fuzz
  target of the collection reader.
- `composer.json`, `phil-dev.php`, `composer-dependency-analyser.php`, `CONTRIBUTING.md`, `SECURITY.md` and
  `CODE_OF_CONDUCT.md`.
