# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/loot-tables` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.1-alpha.

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- `LootDrawer::verify()` copied the commitment and the result of a proof before measuring them: a proof of a million
  results took tens of megabytes. The length of the commitment, and one die in the result for each table of the box, are
  checked first.

## 0.5.0-alpha - 2026-12-18

### Added

- The proof of a draw shows on the proof page shared with `tilttek/dice` and `tilttek/secret-rolls`, from
  `tilttek/dice-bundle`: `Proof::ofLootDraw()` reads `RevealedDraw::proof()` as it is; see [Drawing](doc/drawing.md).
- `Provenance`: the source and the licence of a table — an SPDX identifier or the licence in words, the work and its
  authors, an `http` or `https` URL and a version —, given to `LootTable` and `LootTable::ofTexts()` and read by
  `CatalogReader` under `provenance`. It is not part of the fingerprint of a box.
- `LootBox::licences()`, the licences of its tables each once, and `LootBox::unattributed()`, its tables without a
  provenance.
- `Odds\TableOdds` and `Odds\ObjectOdds`: the objects of a table — its entries of the same name — with the faces that
  give each; `repeatChance()`, the chance that the same object comes back over 1 to 1000 rolls, the birthday problem.
- `Odds\BoxOdds` and `Odds\TableRepeat`: what a purchase of 1 to 100 boxes rolls of each table and its chance of a
  repeat, shown before the purchase; `anyRepeat()` for the whole purchase.
- `Tier\BonusRolls` and `Tier\TierClimb`: bonus rolls that raise the tier of a table read as a ladder, the first tier
  and the bonuses kept apart, successes past the last tier counted as lost; `odds()`, the chance of each tier reached,
  before anything is rolled.

### Security

- The URL of the source of a table is an `http` or `https` address only, so that a `javascript:` or `data:` URL from a
  catalogue never reaches a link of a page that shows the provenance.

## 0.4.0-alpha - 2026-12-08

### Added

- `LootBox::fingerprint()`: the SHA-256 of all the box gives — its key and name, and each table in order with its key,
  its name and each entry's key, name, image and slot.
- `PendingDraw::commitmentTo($box)`: the commitment to show the buyer before the payment, binding the commitment of
  `tilttek/dice` to the fingerprint of the box; `PendingDraw::boxCommitment()` computes it from both.
- `RevealedDraw::rewards()`: what each table of a result gave — the table, the face, and the key and name of the entry.

### Security

- The proof binds the rewards and the version of the box: `RevealedDraw::proof()` adds `box_fingerprint`,
  `box_commitment` and `rewards`, and `LootDrawer::verify()` is true only when they are those of the box given — its
  fingerprint as it stands, the commitment to it, and the entries the faces give in it. Before, the proof named the box
  by its key and the faces alone, so that a box changed after the commitment — an entry renamed or swapped, with the
  same dice — still verified, and a proof did not say what it gave. A proof published by 0.3 no longer verifies.

## 0.3.0-alpha - 2026-11-17

### Changed

- `PendingDraw::commitment()` is the commitment of `tilttek/dice` to the seed and the nonce of the draw, so that it holds
  for that draw only, and `LootDrawer::verify()` checks the nonce of a proof against it. With `tilttek/dice` 0.3, a
  proof published with a commitment to the seed alone no longer verifies; reserve each nonce of a seed once.
- It requires `tilttek/dice` 0.3.

## 0.2.0-alpha - 2026-11-14

### Changed

- `tilttek/dice` 0.2 accepted as well as 0.1.
- `LootDrawer::verify()` checks the client seed of a proof as `reveal()` does — 1 to 256 bytes of UTF-8 text — before
  rolling the dice again: a proof with an empty client seed, which no reveal gives, or with one that is too long or not
  UTF-8 text, is false, and a long one sent in a public request no longer costs a roll of its length.

## 0.1.0-alpha - 2026-11-11

### Added

- `LootEntry`: an entry with its key, its name of up to 1000 characters, the path or URL of its image and its slot.
- `LootTable`: 2 to 1000 entries rolled with a die of as many sides, the entry of face 1 first; `ofTexts()` for a list
  of texts.
- `LootBox`: the 1 to 10 tables a product rolls, in order, each with its own die; `single()`, `dice()` and the
  `tilttek/dice` pool of the box.
- `LootCatalog`: the tables and boxes of an application by key, every box rolling tables of the catalogue and writing
  its draws within 1000 characters; `CatalogReader` reads it from decoded YAML or JSON, naming the path of a value it
  refuses.
- `PendingDraw`: a secret seed drawn from a secure source, its commitment published first, and a nonce; restored from
  its stored seed.
- `LootDrawer`: the reveal of a box from a pending draw and the buyer's client seed of 1 to 256 bytes of UTF-8 text,
  given after the commitment, through the verifiable rolls of `tilttek/dice`, and the verification of a published proof;
  `RevealedDraw` and its proof.
- `LootResult`, `Pick` and `DrawSource`: one face and one entry per table, verifiable or entered from physical dice.
- `ShopCode`: one character per die, the digits then the hexadecimal continued to `K` for a d20, written and read back
  in either case.
- `DrawText`: the faces joined by `-` and the names of the entries, written and read back from the faces alone.
- `LootException`, `InvalidLoot`, `UnknownLoot` and `InvalidCode`.
- Fuzz targets for the shop codes and the draw texts, and benchmarks of the reveal, the verification and the codes.
- Documentation: installation, tables and boxes, drawing, codes, exceptions, extension points, testing and
  reference.
- Community files: contribution guide, code of conduct, security policy and MIT licence.
