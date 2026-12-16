# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-economy` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.2-alpha - 2026-12-16

### Changed

- Requires `tilttek/points` 0.4, the minor version published on 2026-12-15, and no earlier one.

### Security

- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-11

### Changed

- Accepts `tilttek/points` 0.3, released beside this version, as well as 0.2.

## 0.1.0-alpha - 2026-12-08

### Added

- `CoinSystem`, `Denomination` and `Coins`: 1 to 10 coins of distinct values from 1 to 10⁹ base units, the smallest
  worth 1, each a whole multiple of the next smaller one; an amount split in the fewest coins, a handful valued, the
  system read from plain values and written back.
- `Holder`: a character through the reference of its sheet (any kind but `npc`), or a holder the game plays through
  its code, on the account `redemption:larp-economy.npc.<code>`; read back from its account or its text.
- `Economy`: coins struck by the mint (`issuance:larp-economy.mint`), paid from purse to purse, withdrawn into the sink
  (`redemption:larp-economy.sink`), each under a key — a replay moves nothing, a key reused for another movement is a
  named conflict —, a purse never below zero (`appendCovered()` of the ledger); `balance()`, `purse()`, `statement()`
  (1 to 1 000 movements), `circulation()` and `audit()` of up to 10 000 purses; `CoinMovement`, `CoinMove`,
  `Circulation` and `Audit`.
- `Donation\Need`, `Donation\Pledge` and `Donation\PledgeState`: a need of 1 to 10 000 units and 0 to 10⁶ points per
  unit, in a currency of the points, closed when asked; a pledge of 1 to 1 000 lots of 1 to 10 000 units, whole or
  divisible, offered, accepted, received, withdrawn or declined; their stored forms checked on reading (RFC 3339
  moments read back to the same text).
- `Donation\LotMatcher`, `LotMatch` and `Allocation`: the exact count in whole lots, from the fewest pledges, then as
  much as possible from the oldest; a sliding window per remainder makes each pledge cost the quantity, never the lots,
  and 2 bytes per quantity and per pledge are kept to walk back; 200 pledges and 10 000 units at most.
- `Donation\DonationDrive`, `NeedStatus` and `Receipt`: the status of a need and its suggestion among the first 200
  offered pledges, `accept()`, `acceptSuggested()`, and `receive()`, which grants the points once through
  `Points::grant()` under `larp-economy.donation:<need>:<pledge>` and can be replayed after a cut.
- `Event\CoinsMoved`, `Event\PledgeAccepted` and `Event\DonationReceived`, naming identifiers only.
- `Exception\LarpEconomyExceptionInterface`, `InvalidLarpEconomy`, `InsufficientCoins`, `CoinMovementConflict` and
  `DonationRefused`; the refusals of `tilttek/points` and `phil/resource` wrapped, `UnknownCurrency` let through.
- The fuzz targets `coin-system` and `pledge`, and the benchmark of the largest match, a coin system read and an amount
  split, coins struck and paid, and a pledge read back.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
