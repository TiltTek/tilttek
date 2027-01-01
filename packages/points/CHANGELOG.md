# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/points` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.4-alpha.

### Changed

- The documentation says what to do with a prize whose winner changed after a correction: tell the organiser, and revoke
  it only once they decide.
- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

## 0.4.3-alpha - 2026-12-29

### Fixed

- Points a released hold gives back to a credit that expired in part expire in their turn. The second expiry of the credit
  was written under the key of the first: it was refused with `MovementConflict`, or with `LedgerContention` when both had
  the same amount, and every spending, transfer and hold of the member was refused with it. Its key is now
  `#expire-<position>:<hash>`; the credit is named by `Movement::$reverses`, as before. The accounts already blocked are
  freed by their next expiry.
- `Points::expireAll()` stopped at the first member whose expiry failed. It sees to every member, then raises the first
  failure again.

## 0.4.2-alpha - 2026-12-26

### Fixed

- Erasing a member paid from a hold by `Points::payOut()` keeps the payout, as it keeps a transfer: `erased:member` is
  written in place of the member, and its cause is dropped. It was deleted, so that the points paid came back to the
  hold and `release()` could give them to the payer. The payouts already deleted are not written again: see
  [the check of the holds](doc/erasure.md#holds-damaged-before-042).

### Changed

- `Ledger::eraseMember()` keeps the payouts the member received from the hold of someone else, and still deletes
  everything between the member and their own holds: a ledger of the application follows the shared `LedgerTestCase`,
  which has a test for each.

## 0.4.1-alpha - 2026-12-16

### Security

- A capped earning rule gives nothing for an activity the journal wrote more than five minutes after the end of the
  period it is dated in: a client that set its gesture back to a day whose cap it had not used no longer collects that
  cap. The period stays the one of the declared moment; the leeway is `PointsProjection`'s new last argument,
  `$lateness`, and a deduction still takes its points (audit T-60).

## 0.4.0-alpha - 2026-12-15

### Added

- What a member earned: `Points::earned()` adds the points the member earned from the sources named — earning rules,
  manual grants that count —, net of reversals and deductions, spent or not; transfers, refunds and resets never
  count. It is what `tilttek/badges` reads for a badge opened by earned points.
- Expiry notices (GP3): `Points::expiring()` returns an `ExpiryNotice` — the member's credits with points left whose
  lifetime ends within a period, their exact amount and the first date —, and `Points::expiryNotices()` those of every
  member, the task a scheduler runs before the expiry.
- Deduction rules (GP24): an `EarningRule` declared with `deducts: true` — `deducts` in `Rules::fromArray()` — takes
  its points for a gesture the site names, by a derived movement `#deduct:<rule>:<activity key>` of the new kind
  `Deducted`, capped like a gain, written as it is below zero and reversed by the activity's cancellation.
- Resets (GP22): `Points::reset()` brings the available balance back to zero by one decided movement of the new kind
  `Reset`, to or from the `reset` issuance account, the history and the holds kept.

### Changed

- `MovementKind::derived()` includes `Deducted`: a ledger of the application forgets it before a rebuild, as it does
  the other derived kinds.

## 0.3.0-alpha - 2026-12-11

### Added

- Holds, after TigerBeetle's two-phase transfers: `Points::hold()` sets points aside under a key, out of the available
  balance and still in the total; `capture()` spends what is left of the hold on a redemption, `payOut()` pays part of
  it to a member, `release()` gives what is left back. Each settlement is a movement of its own — the kinds `Held`,
  `Captured` and `Released`, the account type `Hold` — and the hold's movement is never rewritten.
- `Points::held()` and `Points::total()`, beside `balance()`, the available balance; `Points::heldUnder()`, what is left
  of a hold.
- Points released go back to the lots the hold took them from, newest first, and keep their lifetime: `Lots` remembers
  what each open hold took, `LotsCheckpoint` keeps it under `holds`, and the expiry forgets the holds captured in full.

### Changed

- `Ledger` gains `held()`, the points an account holds; a ledger of the application implements it.
- The alias of the `main` branch is `0.3.x-dev`, the minor version these changes open, so that the packages that require
  0.3 install beside the main branch.

## 0.2.0-alpha - 2026-11-14

### Added

- `LotsCheckpoint`: the lots of an account in a currency at a position — the lots with points left and the debt —,
  with its plain values for a ledger that stores it as JSON; `Lots::resume()`, `Lots::checkpoint()` and
  `Lots::balance()`.
- `LedgerContention`: raised when the account changed during each attempt to expire its credits.

### Changed

- `Ledger` gains `appendAfter()`, which appends a movement only if the debited account has no entry after a position,
  as one step that a covered append of the same account cannot slip between, and `keptLots()` and `keepLots()`, which
  keep a checkpoint of an account's lots; `forgetDerived()` and `eraseMember()` delete the checkpoints. A ledger of the
  application implements the three methods.
- `Points::expire()` starts from the checkpoint the ledger kept and reads only the entries written after it, instead of
  the whole history of the account, then keeps a new checkpoint; it reads the whole history again when the checkpoint
  no longer matches the balance.

### Fixed

- A spending or a transfer that slipped between the expiry's read of the lots and its write could leave a balance below
  zero: each expiry is now written only if the account has no newer entry, and read again otherwise.

## 0.1.0-alpha - 2026-11-11

### Added

- `AccountType` and `Account`: members' accounts named by their `phil/resource` reference, issuance accounts named by
  a rule or a source, redemption accounts named by what points pay for, the expiry account and the account that
  stands for an erased member; written as `type:name` and read back.
- `Currency` and `Currencies`: currencies named by the application, each with the lifetime of its credits as an ISO
  8601 duration or none, the first one the default; `Currencies::fromArray()` from a configuration.
- `MovementKey` and `MovementKind`: the key that makes a movement written once, the application's keys kept apart from
  the `#`-prefixed keys the library derives, and the kinds of movement, three of them derived from the activity and
  recomputed by a rebuild.
- `Movement`, `LedgerEntry`, `Recorded` and `Erasure`: points moving from a debited account to a credited one, from 1
  to 10^15, with the moment they count at, the activity that caused them and the movement they undo; the entry at its
  position, its plain values for an export, and what writing and erasing returned.
- `Lot` and `Lots`: what is left of each credit, the debits taken from the lot they name, then from the oldest live
  lots, then from the others, and the debt the next credits pay first.
- `Period`, `Cap`, `EarningRule` and `Rules`: points per unit of an activity's quantity or per activity, in a
  currency, for verbs by pattern and context conditions, capped per member over a day, an ISO week, a month, a year or
  ever, counted in the rules' timezone; `Rules::fromArray()` from a configuration.
- `Ledger`, `InMemoryLedger` and `Reading`: a movement written once by key and its key refused for another movement, a
  payment written only when the balance covers it, balances, the net between two accounts over a period, statements in
  order, the members credited before a cutoff, the derived movements forgotten before a rebuild, and the erasure of a
  member that keeps the transfers with other members. `InMemoryLedger::reset()` empties the ledger, for a long-running
  process.
- `Points`: balances and histories by currency, grants and revocations from a source, spendings on a redemption,
  refunds, transfers between members, the credits due expired before a payment is checked, the expiry of one member
  or of every member, and the erasure of a member.
- `PointsProjection`: a projection of `tilttek/activity` that turns each recorded activity into the points its rules
  give, once per rule and activity, reverses them when the activity is cancelled, and forgets the derived movements of
  a period before a rebuild.
- `PointsException`, implemented by `InvalidPoints`, `MovementConflict`, `InsufficientPoints`, `UnknownCurrency` and
  `UnknownMovement`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
