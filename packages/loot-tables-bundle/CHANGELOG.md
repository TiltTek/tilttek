# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/loot-tables-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Changed

- Accepts `phil/commerce-bundle` 0.9, the minor version its main branch opens, as well as 0.8.

### Fixed

- The documentation installs the recipes of the kit one at a time, from the address of the PHIL UX kit, and says that
  `symfony/http-client` is needed: its command named several at once, which `ux:install` refuses, and no kit.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, list the rows the old collation had confused, then run the migration that
the next `doctrine:migrations:diff` writes; every row is kept. On every platform, that migration adds a column, which
the new code reads. See [Upgrading to
0.4.0-alpha](doc/installation.md#upgrading-to-040-alpha).

### Changed

- **Breaking with `phil_commerce.refunds.single_step`**: the refund that `LootReengagements::refuse()` grants no longer
  leaves by itself, as `phil/commerce-bundle` 0.8 only grants. Call `SingleStepRefunds::finish()` once the refusal is
  committed.

### Security

- **Migration.** Two refusals of the same new commitment sent at once no longer grant two refunds, nor does a unit
  accepted and refused at once get drawn and refunded: `tilttek_loot_draw` takes a `version` column, and the answer
  saved second throws `LootDrawRefused::changedMeanwhile()`, which rolls its refund back.
- **Migration.** On MySQL and MariaDB, the draws of the order `A-1` are no longer listed for `a-1`, on the buyer's page,
  in the results and on the production sheet: `BinaryKeysListener` gives `order_number`, `line`, `option_code` and
  `drawer` the `utf8mb4_bin` collation. The units of two lines whose keys differ by case are no longer mixed, and the
  repository tells apart two numbers that differ by a trailing space.
- Requires `phil/commerce-bundle` 0.8, and no longer accepts the versions before it, where MySQL and MariaDB took two
  orders whose numbers differ by case for one. Run its migration on MySQL and MariaDB.

## 0.3.2-alpha - 2026-12-26

### Changed

- The development requirements take `phil/ux-kit-bundle` 0.11, the minor version released with it, and no earlier one.
- Accepts `phil/commerce-bundle` 0.7, the minor version its main branch opens, as well as 0.6.

### Security

- Requires `tilttek/loot-tables` 0.5.1-alpha, its latest security release; earlier versions are no longer accepted.
- The development requirements take `tilttek/dice` 0.4.0-alpha, its latest security release, and no earlier one.

### Fixed

- `LootDraw` keeps `createdAt()`, `revealedAt()`, `offeredAt()` and `answeredAt()` in UTC and gives them in UTC: under a
  PHP time zone other than UTC, they came back shifted, or an hour off the night the clocks go back. The columns do not
  change; an application whose clock does not give UTC converts the draws already kept once, as
  [the installation](doc/installation.md#upgrading-from-031-alpha) describes.

## 0.3.1-alpha - 2026-12-22

### Changed

- The development requirements take `phil/ux-kit-bundle` 0.10, the minor version released with it, and no earlier one.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.3.0-alpha - 2026-12-18

Six columns are added to the table of the draws.

### Added

- `LootReengagements` (public service): the buyer's answer to a new commitment, `awaiting()`, `accept()` and
  `refuse()`. A refusal grants, through `Refunds::grant()` of `phil/commerce-bundle`, the refund of the unit's share of
  its line — its subtotal and its own adjustments, split between its units —, from a completed payment of the order.
- `LootDraw::offer()`, `accept()`, `refuse()`, `isBoundTo()`, `awaitsAnswer()`, `isRefused()`, `answer()`,
  `answeredAt()`, `offeredCommitment()`, `offeredAt()` and `firstCommitment()`; the enum `ReengagementAnswer`;
  `LootDraw::REFUSED`, what the order line keeps of a unit refunded.
- The component `TilttekLootTables:Odds`, for the product page: before the purchase of 1 to 100 boxes, each table of
  the box with its source and licence, the chance of each object, and the chance that the same object comes back over
  the boxes bought — the birthday problem —, through `BoxOdds` of `tilttek/loot-tables` 0.5.
- `tables.*.provenance` in the configuration: the `licence`, the `source`, and the `url` and the `version` of a table,
  checked when the container is compiled.
- The component `TilttekLootTables:Commitments` shows the new commitment offered and asks for the buyer's answer, then
  the first commitment beside the one accepted, or the unit refunded.

### Changed

- `LootDraw` keeps a new commitment in six new nullable columns, `offered_seed`, `offered_commitment`,
  `offered_box_commitment`, `offered_at`, `answer` and `answered_at`: the application's migration adds them, as
  [the installation](doc/installation.md#upgrading-to-030-alpha) describes.
- Once a new commitment is accepted, `LootDraw::commitment()`, `boxCommitment()`, `shownCommitment()`, `pending()` and
  `revealedSeed()` give those of the new seed; `firstCommitment()` keeps the one shown when the order was placed.
- `LootOptionDrawer` takes `SecureSeeds` as its last argument, for the seeds of the new commitments.
- Requires `tilttek/loot-tables` 0.5, for the odds and the provenance of the tables.
- Requires `phil/money` 0.2, in which the share of a unit is counted, rather than only for development.
- The development requirements take `phil/paged-media` 0.2, the minor version published on 2026-12-16, and no earlier
  one.
- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.
- Requires `phil/commerce-bundle` 0.6, the minor version released with it, and no earlier one.

### Security

- A box changed between the order and the payment is offered again rather than left undrawn: `LootOptionDrawer` draws a
  new seed — never the first, which the shop knew when the box changed —, commits it to the box as it stands, shows it
  to the buyer and refuses the draw until they answer. Accepted, the unit is drawn under the new commitment and its
  proof verifies against it; refused, the unit is never drawn and its share is refunded. Before, the unit stayed
  undrawn, with nothing for the buyer to do and nothing refunded.
- Refuses `symfony/form` before 8.2.2 when installed: the package runs it when the application has it, and the security
  releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The
  advisories fixed: `symfony/form` `CVE-2026-151734` and `CVE-2026-149616`.

## 0.2.2-alpha - 2026-12-16

### Changed

- The development requirements take `phil/money` 0.2, the minor version published on 2026-12-15, and no earlier one.
- The development requirements take `phil/ux-kit` 0.9, the minor version published on 2026-12-11, and no earlier one.

### Security

- Requires `symfony/workflow` 8.2.2: the security releases of Symfony of 2026-12-16 fix the advisories on the earlier
  versions, which are no longer accepted. The advisories fixed: `symfony/workflow` `CVE-2026-151742`.
- Requires `phil/commerce-bundle` 0.5.8-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.1-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests the components answer;
  earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-08

### Changed

- `LootDraw` keeps the commitment to the box in a new nullable column, `box_commitment`: the application's migration
  adds it, as [the installation](doc/installation.md#upgrading-to-020-alpha) describes. Draws committed before keep
  `null`, are still revealed, and verify against the commitment of their seed.
- `LootDraw::commit()` takes the box after the pending draw; `LootDraw::boxCommitment()` and
  `LootDraw::shownCommitment()`, the value to show the buyer, are new. `LootDraw::commitment()` is still the commitment
  of the seed alone.

### Security

- The buyer is shown, before the payment, the commitment to the box, `PendingDraw::commitmentTo()` of
  `tilttek/loot-tables`, in place of the commitment of the seed alone: it binds the seed and the box as it stands when
  the order is placed. A draw is revealed only from that box — a box changed between the order and the payment is
  refused with `LootDrawRefused`, the unit left undrawn — and `LootResults::verify()`, the buyer's page, the production
  sheet and the replay command check the proof's `box_commitment` against the one shown. Before, a box changed before
  the reveal was drawn as it stood, and nothing the buyer had been shown told them.
- Requires `tilttek/loot-tables` 0.4, whose proof binds the rewards and the version of the box: the proof of a draw keeps
  the fingerprint of the box, the commitment to it and what each table gave, and a draw is verified only against the box
  as it was drawn. Before, a box changed after the draw — an entry renamed or swapped, with the same dice — still
  verified on the buyer's page, on the production sheet and in the command that rolls a draw again. A proof kept by an
  earlier version no longer verifies.
- Requires `phil/commerce-bundle` 0.5.5-alpha, whose payment webhook refuses a body declared too long before reading it,
  and whose messages no longer copy a client address; earlier versions are no longer accepted.

## 0.1.3-alpha - 2026-12-01

### Security

- Requires `phil/commerce-bundle` 0.5.4-alpha, which bounds the body of a payment webhook it reads before the gateway
  verifies it, and no longer accepts the vulnerable versions of its own dependencies; earlier versions are no longer
  accepted.

## 0.1.2-alpha - 2026-11-25

### Changed

- The development requirements accept `phil/ux-kit` 0.6, the version published on 2026-11-24, and no earlier one, so
  that the package installs on its own beside the published version of the kit.

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.1.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/service-contracts` 3.8,
  `symfony/translation-contracts` 3.8.

### Fixed

- It requires `phil/commerce-bundle` 0.5, the version published the same day; its requirement of 0.2 or 0.3 kept it
  from installing beside the published versions.

## 0.1.0-alpha - 2026-11-20

### Added

- `TilttekLootTablesBundle` and its configuration: the tables and the boxes, read into a `LootCatalog` and checked when
  the container is compiled; whether a draw must be committed before the payment; whether the draws are committed
  when the order is placed; where the draws are kept; where the recipes of the UX kit are.
- `Drawers`: the drawers an option names to be drawn here, `loot-box:<key>` for a box of the catalogue and `loot-text`
  for a text drawn among the entries of its option, and the box each draws.
- `SecureSeeds`: the seeds of the draws, 32 bytes drawn from `Random\Engine\Secure`, the only engine it takes.
- `LootCommitments`: one draw committed per unit of each option drawn here when the order is placed, its seed kept
  secret and its commitment shown, the entries of a text kept as they were; committing again keeps the first.
- `CommitOnPlace`: the listener of the commerce core's order workflow that commits the draws as soon as the order is
  placed, turned off by `commit_on_place: false`.
- `LootOptionDrawer`: the commerce option drawer that reveals each unit once after payment, from the server's seed
  alone with the identifier of the draw as its client seed, the order line keeping the draw text of a box or the text
  drawn; a unit never committed is refused unless `require_commitment` is off.
- `PhysicalDice`: the physical dice of each unit entered at a register as shop codes, recorded on the order line and
  kept as draws of physical dice; the box and the number of units a form asks for.
- `LootResults`: the draws of an order and the draw of an identifier, the result of each with its entries, its shop
  code, its verification against the commitment shown, and the draw rolled again from the seed it revealed.
- `LootPrint`, `PrintedDraw` and `PrintState`: what is printed of each draw of an order, read from `LootResults` — its
  entries with their images and slots, the text drawn, the shop code, and where it stands.
- `ReplayDrawCommand`, `tilttek:loot-tables:replay`: a revealed draw rolled again from its seed, checked against what
  was kept and against its commitment.
- `PhysicalDiceType`, the form of the physical dice, one field per unit, each code read against the box before
  anything is entered, and the component `TilttekLootTables:PhysicalDice` that draws it on the register's page.
- The Twig component `TilttekLootTables:Commitments`: the draws of an order on the buyer's page without JavaScript,
  each a `Card` of the UX kit with a `Badge` of where it stands, its commitment, and once revealed its seed, its
  entries and its shop code; `KitComponents` and `KitSubdirectoryPass` name the recipes after the Toolkit's
  subdirectory; translations in English and French.
- `LootSheetPdf`: the production sheet of an order's draws in PDF, written from `LootPrint`, through
  `phil/paged-media` when it is installed.
- `LootDraw` and `LootDrawRepository`: the draws in the Doctrine table `tilttek_loot_draw`, their seeds published once
  revealed, or in memory for tests, reset with the kernel; `LootDrawRefused`.
- The Flex recipe: the bundle registered and its configuration copied.
- Documentation: installation, configuration, drawing orders, physical dice, results, screens, production sheet,
  exceptions, extension points, testing and reference.
- Community files: contribution guide, code of conduct, security policy and MIT licence.
