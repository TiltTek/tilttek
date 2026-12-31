# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/generator` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

### Added

- `Catalog::onDemand()`, the `$source` argument of `Catalog` and `Definition\Contract\CatalogSource`: a catalog whose
  lists and generators are read one by one, when a draw asks for them.
- The `$checked` argument of `Generator`, for a catalog a generator checked before, kept in a cache since: nothing is
  read, checked or compiled until a draw uses it, whatever names it — a template, a variable, a tag. The sandbox and the
  limits are the same, and so is the result of a seed.
- `Reader::split()`: documents split into one by list and by generator, what a cache keeps to read them alone.
- The `$threads` argument of `SystemTimer`: whether other threads may work in the process, as in a thread-safe PHP by
  default.

### Fixed

- `Limits::$milliseconds` and `Limits::$drawMilliseconds` count the processor time of the process, no longer the time on
  the clock: on a busy machine, an ordinary draw that waited for its turn passed 250 milliseconds and failed with
  `LimitExceeded`. The default values are the same, and a template that computes without end is still stopped. On a
  thread-safe PHP, such as FrankenPHP, or without `getrusage()`, the clock is read as before.

## 0.3.0-alpha - 2026-12-26

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- The memory of a result is checked inside an expression too, before a text or an array is copied — `~`, an
  interpolation, a filter that rewrites a text, `+` and `...` on arrays, an output —, and at each pick: a single
  expression, or the cells of a map, could take many times `Limits::$megabytes` between two steps. Templates compiled
  into a cache directory by an earlier version are compiled again.
- The memory of a whole draw is bounded by `Limits::$drawMegabytes`: each result started again from nothing, and a
  hundred of them could take a hundred times the limit of one.
- The values and arrays of a `where:` and a `not:` are counted against `Limits::$steps` by pick, and the time is checked
  before: an array that holds itself twice, twenty times over, unfolded into a million values.
- The tags a pick filtered on are no longer kept from a draw to the next, only their digest: 64 filters by list, as long
  as a template makes them, stayed in the memory of a long-running process.
- `FileLoader` bounds the files, their bytes and the values they hold, YAML aliases unfolded; a file too long is refused
  before it is decoded.
- A Markov list of more letters than `Limits::$letters` is refused before it learns, and what the lists learnt is kept
  under the same limit, all lists together: up to 64 models by list were kept, without a total.
- The number and the bytes of the templates of a catalog are bounded, before Twig reads any.
- `TraceryImporter` bounds the variables it passes from a generator to another: a chain of generators read each of them
  again for every variable, without counting the work (audit T-28).
- `PerchanceImporter` bounds the parts of the entries and the bytes of the templates it writes: a `selectMany(100)` of 19
  bytes wrote a hundred picks, and fifty of a section with a long name wrote 10 MB (audit T-29).
- `TraceryImporter` bounds the bytes of the templates it writes: each call wrote again every variable the generator
  receives, 11 kB of grammar giving 2.5 MB. It no longer sorts the variables of a generator when a tag reads a variable
  of the same name, which took a quadratic time (audit T-30).
- An action of a Tracery rule is read without a copy of the rest of the rule, which took a quadratic time (audit T-32).
- `TraceryImporter` bounds the parts of the rules, and the variables kept at each draw of a generator: 21 kB of grammar
  took 105 MB (audit T-34).
- The lines of Perchance tables are read one at a time, and the entries of all the sections are bounded: empty lines
  alone took up to fifty times their size (audit T-63).
- The values of an array are counted against `Limits::$steps`, and the time checked, before an expression goes through
  it: a comparison (`==`, `<`, `in`, `is same as`…), or the check of its texts by the sandbox. Arrays that held
  themselves twice, 24 times over, took 33 seconds in a template of 1 KB, past the limit of 250 milliseconds.
  `LimitExceeded` names them `values per array`, those of a `where:` or a `not:` included. An arrow function checks
  the time at each turn.
- A template that nests more than 500 levels of tags and expressions, or more parentheses than PHP's stack holds, is a
  problem of the catalog, `InvalidCatalog`: 5,000 additions in a row took 17 seconds to compile, then stopped on an
  error of PHP.
- `PerchanceImporter` reads a reference in linear time: `[a`, 40,000 spaces and `b]` took 0.4 seconds, and four times
  more for twice the spaces.

### Added

- `Limits::$drawMegabytes` (64), `$files` (1000), `$fileBytes` (2 MiB), `$loadBytes` (16 MiB), `$values` (1 000 000),
  `$templates` (5000), `$templateBytes` (64 KiB), `$catalogBytes` (1 MiB) and `$letters` (100 000).
- `FileLoader` takes `Limits` as its second argument.
- `TraceryImporter::MAX_PARTS` (100 000), `MAX_LINKS` (500 000) and `MAX_TEMPLATE_BYTES` (2 MiB), and
  `PerchanceImporter::MAX_PARTS` (100 000) and `MAX_TEMPLATE_BYTES` (2 MiB).

### Changed

- A draw, a catalog or a loading past the new limits, accepted before, is refused: with `LimitExceeded`,
  `InvalidCatalog` and `InvalidDefinition`. Give higher `Limits` to `Generator` and to `FileLoader` to accept it.
- A grammar or tables past the new bounds of the importers, accepted before, are refused with `InvalidDefinition`. These
  bounds are constants: split the grammar or the tables to import them.
- The development requirements name `phil/bench`, which runs the benchmarks.

## 0.2.6-alpha - 2026-12-22

### Security

- Requires `twig/twig` 3.32.1: the security release of Twig of 2026-12-21 fixes the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`, `CVE-2026-156285` and
  `CVE-2026-156286`. `CVE-2026-156288` touched the templates this package renders in a sandbox: the result of an
  operator, such as `[object] + []`, printed an object whose `__toString()` the policy does not allow.

## 0.2.5-alpha - 2026-12-08

### Changed

- The English `plural` is made by the inflector of `symfony/string`, now required, in place of the package's own rules
  and its table of irregular plurals: `children`, `cacti`, `quizzes`, `heroes` and the other plurals the inflector
  knows are given; where it gives several, the last is taken (`people`, `dwarves`, `indexes`), but `-fs` rather than
  `-ves` for a word that does not take it (`chiefs`, `beliefs`), and `werewolves` follows `wolves`. The plurals it gets
  wrong are built in: `dice`, `humans`, `shamans`, `talismans` and other words in `-man`, `viruses`, `bonuses` and other
  words in `-us`, `mongooses`; a word it does not know that ends in `s`, `x`, `z`, `ch` or `sh` takes `-es`. A word in
  capitals whose plural does not end it is pluralized in capitals: `CITY` gives `CITIES` rather than `CITies`, `MAN`
  gives `MEN`.

## 0.2.4-alpha - 2026-11-25

### Security

- `twig/twig` 3.31.1 or later required, for the fixes of its sandbox in 3.31.1: the policy is checked in more places,
  and a template can no longer replace the content of a `Markup`.

## 0.2.3-alpha - 2026-11-24

### Changed

- The tests count the work of the costliest draw in readings of a clock that moves forward at each reading, rather
  than on the wall clock: a busy machine no longer fails the load test, and a draw that renders without reading the
  clock still does.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

### Fixed

- The documentation in French: its links to the section on where the text comes from reach that section.

### Security

- `twig/twig` 3.31 or later required, for the fixes of its sandbox in 3.29: a template naming another one with `use`
  is refused before that template is loaded. The templates render in a `Twig\Sandbox\Sandbox`, in a Twig environment
  of their own, under the same strict policy.

## 0.2.2-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 required: 0.1 is no longer accepted.

### Fixed

- A list whose entries, or a text generator whose templates, have weights that add up to more than `PHP_INT_MAX` is
  refused with `InvalidDefinition` when it is built, rather than failing with a `TypeError` at its first draw.

### Security

- A seed is at most `Draw::SEED_LENGTH` (256) characters long; a longer one is refused with `InvalidDefinition`.

## 0.2.1-alpha - 2026-11-17

### Changed

- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.2.0-alpha - 2026-11-14

### Added

- The budget of a result checked inside its templates: each turn of a `for` loop and each `{% set %}` is a step,
  counted against `Limits::$steps` (10 000), with the memory the result has grown by checked against
  `Limits::$megabytes` (16) and the times of the result and of the draw checked at each step.
- `between(min, max)` in the templates: a whole number in a range, with the draw's randomness, counted as a pick.
- `generate(name, count, with: {…})`: values given to the generator called, as variables of its variables, body and
  fields.
- Attributions: `source`, `licence` and `attribution` on a list, an entry or a generator (`Attribution`), an entry's own
  taking the place of its list's; `DrawResult::$attributions`, once each in the order the draw first used them, and
  `attributions` in `DrawResult::toArray()`.
- `TraceryImporter`: Tracery grammars into lists and generators — symbols, `#symbol#`, the modifiers `.capitalize`,
  `.capitalizeAll`, `.a` and `.s`, actions `[name:rule]` and `[name:one,other]` whose variables are given to the
  generators drawn after them, as far down as they read them —, with a prefix, an attribution and a language.
- `PerchanceImporter`: tables in the subset of Perchance's syntax without JavaScript, as the specification of the
  project perhaps delimits it — sections, weights, references, `selectUnique` and `selectMany`, inline choices,
  ranges and dice, comments, fenced blocks of Markdown —, with a prefix, an attribution and a language.
- `Imported`: the document an import made, the generator to start from, and the document read into a catalog.
- `MapSchema`: a map exported as JSON with the identifier and the version of its schema, and the JSON Schema
  (draft 2020-12) of square, hex and graph maps, shipped as `schema/map.v1.json`.
- Fuzz targets of the two importers, `tracery` and `perchance`.
- The documentation of the imports, the attributions, the budget of a result and the export of maps.

### Changed

- `replace` and `join` in the templates are the generator's own: they refuse to make a text longer than
  `Limits::$bytes` (65 536), measured before the text is made, and refuse a part that is not a text.
- The time limits are also checked at each step inside a template, so that a loop that never picks stops at the turn
  that crosses them.
- `source`, `licence` and `attribution` are no longer field names of an entry.
- The documentation says that templates written by others — members of a site, authors of an imported grammar — may be
  loaded and drawn within the limits.
- `tilttek/dice` 0.2 accepted as well as 0.1.

### Fixed

- The table `hook`, in English and in French: the entry whose text holds a comma is quoted, so that it is read whole
  instead of cut at the comma; Symfony Yaml 8.2.0-BETA2 refuses the unquoted form.
- A list or a generator whose name is made of digits only, which YAML and JSON decode as an integer key, is read.

### Security

- A template could loop over picks without counting the turns, and grow a text by `~`, `replace` or `join` until the
  memory ran out: the steps, the memory and the bytes made are now bounded inside each render.

## 0.1.0-alpha - 2026-11-12

### Added

- The definitions: `Entry` with its text, weight, fields and tags, read like an array; `EntryList`; `Template`;
  `TextBody` with its filters, `ObjectBody` with `TemplateField` and `GenerateField`, `GridBody` with `MapLayout` square
  or hex, `GraphBody` with fixed or rolled nodes and extra passages; `GeneratorDefinition` with its variables and
  language and its state of `StateValue`s, start and next templates, at most 32 by names that a variable or a field of
  the generator does not take; `MarkovChain` with its order, its lengths and whether entries come out; `EntryList` that
  invents words by a chain; `Catalog` by name, refusing duplicates.
- `Reader` and `FileLoader`: YAML and JSON documents, one or many lists and generators by file, a list as a sequence of
  entries or as a map of its `entries` and its `markov` chain, a generator's `state`, directories searched in depth in
  the order of their paths, and each error with its place; `Reader::isName()`, which a name with a line break after it
  does not pass.
- `Generator`: every template, a state's included, compiled in Twig's sandbox when the catalog is built, and every
  problem listed in one `InvalidCatalog` — syntax, tags, filters, functions and tests outside the sandbox, the range
  operator, unknown lists, tags and generators, unknown languages and filters, dice expressions that do not parse.
- The templates' functions: `pick` by weight, by tag, several without duplicates, with exclusions, the entries of a list
  filtered on the same tags kept from one pick to the next with their running weights, up to 64 filters by list;
  `generate`, once or several times without duplicates; `roll` on `tilttek/dice`; variables shared by a result;
  structured results whose fields see the earlier ones; text with its spaces made one.
- The grammars and their filters `elide`, `article`, `agree`, `plural` and `upper_first`: French elision, forms before a
  vowel, contraction, aspirated h, articles, feminine and plural with their exceptions; English `a` and `an`, articles
  and plural with its irregular words; Spanish `el` before a stressed a, `del` and `al`, articles with the neuter `lo`,
  feminine and plural with their written accents; German nominative articles by gender, contractions of a preposition
  and the article, plural by ending with its irregular words; Italian articles by the next sound, elision, articulated
  prepositions and partitive, feminine and plural with their irregular words; Portuguese articles, contractions with
  `de`, `em`, `a` and `por`, feminine and plural with their irregular words, and the count 0 of Brazil and of Portugal;
  the mark `Grammar::KEEP` (`^`) that keeps a word and the word before it as written; the `Grammar` port, documented, by
  which an application adds or replaces a language; `Grammars` by locale, usual form of the locale or language.
- Markov lists: a pick invents a word letter by letter from the runs of letters the chain learnt of the entries, counted
  by their weight, filtered by the tags of the pick, which the word carries; capitalised when every entry is; within the
  shortest and the longest length; never an entry unless the chain allows it; several without duplicates and none
  excluded, compared without regard to case; 50 attempts by word, each counted as a pick, then `ExhaustedList`; the
  chain learnt once by list and tags.
- Tables with a memory: a generator's state, each value given by its start template when the previous state lacks it, by
  its next template otherwise, or kept, its templates seeing `previous` and `state`, then the variables and the body
  seeing both; threaded through the results of a draw, a unique draw dropping a repeated result and the state it left; a
  value longer than 1024 characters stops the draw; another generator calling it starts it again.
- Random tables in `tables/`, each a file standing alone under `table.<name>`: encounters by terrain, magic items, loot
  with unidentified items, shops with their merchant and stock, adventure hooks, rumours of a place, a solo play oracle
  weighing the odds and a chaos factor, and fortunes from cards or tables; written in English in `tables/en/` and in
  French in `tables/fr/`, the two versions of a table with the same lists, generators, state values and fields;
  `Tables` with their names, languages, and the directory and files of each language.
- The maps: square cells with `x` and `y`, hexagons with offset and axial coordinates, graphs whose nodes are all
  reachable, with extra passages, in order.
- Draws: `Draw` with a count, uniqueness, a seed and the previous state, at most 32 names to texts of at most 1024
  characters, in UTF-8, `DrawResult` that says when it is short and carries the state a generator with a memory is left
  in, unique results within a bounded number of attempts, seeded draws on `Xoshiro256StarStar`, and `Limits` on depth,
  picks, time of a result, attempts, results, cells and time of the whole draw, the times checked at each pick and
  before each template is rendered, with `Timer` and `SystemTimer`; nothing of a draw kept for the next one but the entries
  filtered by tag, so that a long-running process can serve one draw after another.
- Exceptions under `GeneratorException`: `InvalidDefinition`, `InvalidCatalog` with its `Problem`s, `UnknownGenerator`,
  `UnknownList`, `UnknownTag`, `ExhaustedList`, `LimitExceeded`, `GenerationFailed`; an exception of the library thrown
  inside a template reaches the caller unwrapped.
- Neutral examples: syllabic names, names invented by a Markov chain, a yes-or-no oracle, an inn in French, a village, a
  dungeon, and three tables with a memory — the weather as a hex flower, a journey and a hexcrawl.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
