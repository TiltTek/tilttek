# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/exchange` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.2-alpha.

### Changed

- `Trades::accept()` refuses with the new `Refusal::CounterpartUnable` when the proposer can no longer pay the points
  they added; it threw `InsufficientPoints`, whose message gives their account and balance, to the recipient. A `match`
  over the refusals needs that case. The recipient's own shortage is still an `InsufficientPoints`.

## 0.4.1-alpha - 2026-12-16

### Security

- `Trades::accept()` checks the member before giving back an offer already accepted: another member asking again
  under its key is refused (`Refusal::NotParty`), and no longer reads the offer (audit T-7).
- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.4.0-alpha - 2026-12-15

### Added

- Gifts (HD25): `Redemptions::reserve()` and `refusal()` take `for`, another member who receives the reward — a streak
  freeze offered to a friend —, paid by the giver; the recipient meets the conditions and counts against the limit per
  member. `Reservation::$recipient`, `holder()` and `withRecipient()`; `recipient` in `toArray()`.

### Changed

- `ReservationStore`: `held()` counts the units of a gift as its recipient's, `ofMember()` returns the gifts received
  too, and `eraseMember()` writes `erased:member` in place of an erased recipient. A store of the application does the
  same.
- Accepts `tilttek/points` 0.4, the minor version its main branch opens, as well as 0.3.

## 0.3.0-alpha - 2026-12-11

### Changed

- `Redemptions` holds the points of a reservation in the ledger, with `Points::hold()`, instead of spending them: they
  leave the member's available balance and stay in the total until the reservation is confirmed, when they are
  captured for the reward, or cancelled or expired, when they are released into their lots. A reservation made before
  is settled by its spending, kept on confirmation and refunded otherwise.
- `Reservation::spendingKey()` becomes `holdKey()`, the same key.
- `Redemptions` and `Trades` check that a lifetime lasts from a fixed instant rather than the system clock, which
  phil/dev-tools 0.5 forbids outside a PSR-20 clock.
- Requires `tilttek/points` 0.3.0-alpha, released beside this version, for its holds; earlier versions are no longer
  accepted.
- The alias of the `main` branch is `0.3.x-dev`, the minor version these changes open, so that the packages that require
  0.3 install beside the main branch.

## 0.2.2-alpha - 2026-11-29

### Security

- `Transfers` writes the points and the line of the journal in one run of a `Transaction`, the last argument of its
  constructor, and counts the allowance again once the points move: a failure of the journal leaves no points moved
  without their line, and two transfers running side by side on a database cannot pass the allowance together.
- `Trade\OfferStore::lockProposer()`, called by `Trades` in its `Transaction`: an offer and a counter-offer lock the
  proposer's offers, count them against the allowance again and only then open, so that two offers of one member at
  the same moment can no longer both pass the allowance. An offer now runs in one run of the `Transaction`;
  `InMemoryOfferStore` has nothing to wait for, and a store of the application's implements the method.
- `Redemptions` settles a cancelled or expired reservation and gives its points back in one run of a `Transaction`, the
  last argument of its constructor: a failure of the refund leaves the reservation open, its points still owed, instead
  of settled with its points lost.

## 0.2.1-alpha - 2026-11-20

### Changed

- `tilttek/points` 0.2 required: 0.1 is no longer accepted.

## 0.2.0-alpha - 2026-11-14

### Changed

- A reservation is written `ReservationStatus::Paying` and becomes `Reserved` once its points are spent, so that no
  cancellation nor expiry settles it between its writing and its payment; `ReservationStatus::isOpen()` tells a
  paying or reserved reservation, and the units of a paying one are held.
- `ReservationStore::settle()` is replaced by `transition()`, a compare-and-set from one status to another;
  `discard()` deletes a paying reservation, and `due()` returns the paying and reserved reservations past their
  lifetime. A store of the application implements `transition()` in place of `settle()`.
- `Redemptions::confirm()` and `cancel()` throw `ReservationPending` while the points are being paid; a payment that
  finds its reservation settled or gone gives its points back, and `RewardReserved` is told once, by the call that
  made the reservation reserved.
- `tilttek/points` 0.2 accepted as well as 0.1.

### Fixed

- Points could be spent for a reservation already cancelled or expired, when the cancellation or the expiry ran
  between the writing of the reservation and the spending of its points.

## 0.1.0-alpha - 2026-11-11

### Added

- `ExchangeKey`: the key the application gives a reservation, a transfer or an offer, 1 to 200 bytes, never starting
  with the `#` of the ledger's derived keys, so that the same key is one exchange.
- `Reward`, `Catalog`, `WritableCatalog` and `InMemoryCatalog`: rewards with a price in a currency of points, a stock
  counting every unit ever available, a period of availability, a limit per member and conditions;
  `InMemoryCatalog::fromArray()` from a configuration.
- `Requirements` and `NoRequirements`: the conditions of the rewards, checked by the application.
- `ReservationStatus`, `Reservation`, `ReservationStore` and `InMemoryReservationStore`: reservations written once by
  key, their units checked against the stock and the member's limit in the same step, settled once, the due ones oldest
  first, a member's reservations and their erasure. `InMemoryReservationStore::reset()` empties the store, for a
  long-running process.
- `Redemptions`: rewards reserved by spending their points on the ledger, confirmed once delivered, cancelled or
  expired with their points given back, the reasons a member cannot reserve, the units left, and a reservation asked
  again resumed where it stopped.
- `Allowance`, `Guards`, `MemberSince` and `NoMemberSince`: no exchange with oneself, a delay for new accounts from the
  joining dates the application tells, and an allowance per day, ISO week, month, year or ever in a timezone.
- `Transfer`, `TransferLog`, `InMemoryTransferLog` and `Transfers`: points given between members within the guards,
  written once by key to a journal the application examines, with what a member gave in the current period.
  `InMemoryTransferLog::reset()` empties the log.
- `ItemMove`, `Inventory`, `InMemoryInventory`, `OfferStatus`, `Offer`, `OfferStore`, `InMemoryOfferStore` and `Trades`:
  offers of items, and points on either side, whose offered items are held until they close; acceptance by the recipient
  in one transaction after checking ownership, tradability, holds and balances; declines, withdrawals, counter-offers
  that close the first offer and open their own, and expiry. `InMemoryInventory::reset()` and
  `InMemoryOfferStore::reset()` empty them.
- `Transaction` and `ImmediateTransaction`: the steps of an exchange as one unit.
- `Announcer`, `SilentAnnouncer` and the events `RewardReserved`, `ReservationConfirmed`, `ReservationCancelled`,
  `ReservationExpired`, `PointsTransferred`, `OfferMade`, `OfferAccepted`, `OfferDeclined`, `OfferWithdrawn`,
  `OfferCountered` and `OfferExpired`, each told once.
- `Erasure` and `ExchangeErasure`: a member's reservations deleted, their open offers withdrawn, and `erased:member` in
  their place in the transfers and offers they had with other members.
- `Refusal` and `ExchangeException`, implemented by `InvalidExchange`, `UnknownReward`, `UnknownExchange`,
  `ExchangeConflict`, `ExchangeClosed` and `ExchangeRefused`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
