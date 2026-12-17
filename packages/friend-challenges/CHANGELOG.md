# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/friend-challenges` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha: `FriendChallenges::report()` no longer refuses the report of a challenge that does not
exist.

### Added

- `Challenge::isVisibleTo()`: whether a member may see the challenge and its proofs, anyone when it is open, otherwise
  the members it names.

### Security

- `FriendChallenges::report()` refused the report of a challenge or a proof that did not exist, and passed on that of a
  challenge between friends: any member learned from it whether a private challenge, or one of its proofs, existed.
  A member who may not see the challenge, nor moderates, now gets the same answer either way: their report still
  reaches the moderators, and that of a challenge or a proof that does not exist is dropped silently. A note refused is
  refused before the challenge is read (audit T-77).

## 0.2.1-alpha - 2026-12-16

### Changed

- Requires `tilttek/points` 0.4, the minor version published on 2026-12-15, and no earlier one.

### Security

- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-11

### Changed

- `PointsPrizeEscrow` holds the points in the ledger, with `Points::hold()`, instead of spending them: they
  leave the creator's available balance and stay in the total; a confirmation pays each payout out of the hold and
  releases the rest, a cancellation releases it. A hold written before, as a spending, is settled as it was.
- Requires `tilttek/points` 0.3.0-alpha, released beside this version, for its holds; earlier versions are no longer
  accepted.
- The alias of the `main` branch is `0.2.x-dev`, the minor version these changes open, so that the packages that require
  0.2 install beside the main branch.

## 0.1.1-alpha - 2026-11-20

### Changed

- `tilttek/points` 0.2 required: 0.1 is no longer accepted.

## 0.1.0-alpha - 2026-11-14

### Added

- `FriendChallenges`: challenges created with their prize held, the same creation sent again giving back the same
  challenge; invitees checked as friends; taking part, declining unseen by the creator, proofs and their review by the
  creator, a vote or a moderator; cancelling before any proof, expiring once the review is over, `expireDue()` for a
  scheduled task; reports to the moderators, freezing, unfreezing, removing a challenge or a proof; each move kept at
  the next version only, tried three times against other writers, settled in the escrow, then announced; `settle()`
  to make an escrow move again after a failure; `erase()` to take a member out of their challenges in bounded batches.
- `Pseudonym`: the open or frozen challenge of an erased creator removed and its prize given back, the waiting proofs
  of an erased participant removed, then a reference of the kind `erased`, drawn for each challenge, in their place;
  a challenge whose creator or winner was erased never settled again; a reference of the kind `erased` given by a
  caller — creator, invitee, participant, judge, author of a report, moderator, member to erase — refused with
  `InvalidChallenge` before anything is written, reported or any point moves.
- `Challenge`, `ChallengeState`, `Visibility`, `Validation`, `Proof` and `ProofState`: an explicit state machine —
  open, frozen, won, cancelled, expired, removed —, each move checked for its member, its state and its time; 50
  invitees, 100 participants, 200 proofs and 5 a participant at most; times kept in UTC to the microsecond and ordered,
  never compared with `==` or `===`; a record written and read back, checked field by field and as a whole.
- `ChallengeDraft`, `ChallengeRules` and `Prize`: identifiers, titles and terms checked; a challenge between friends
  by default; a length, a review and a largest prize set by the site; a prize in a unit of points, never money.
- `Contract\PrizeEscrow`, `PrizeHold` and `Payout`: the prize reserved, confirmed to the winner with the rest given
  back, or cancelled, each move keyed by its hold and following the `PointsHold` contract of
  `tilttek/exchange-bundle`; `Escrow\PointsPrizeEscrow` on the ledger of `tilttek/points` and
  `Escrow\InMemoryPrizeEscrow`, with an adapter on `tilttek/exchange-bundle` in the documentation.
- `Contract\ChallengeStore`, `Contract\Friendship` and `Contract\Moderation`, with `Report` and `ReportReason`, and
  their memory implementations; the store lists the challenges that name a member.
- `Event\ChallengeCreated`, `MemberInvited`, `ParticipantJoined`, `ProofSubmitted`, `ProofDecided`, `ChallengeWon`,
  `ChallengeEnded`, `ChallengeFrozen` and `ChallengeUnfrozen`, dispatched through PSR-14 and carrying identifiers only;
  `ChallengeWon` for the celebration of the PHIL UX kit.
- `Exception\FriendChallengesException`, with `InvalidChallenge`, `ChallengeRefused`, `ChallengeConflict` and
  `EscrowConflict`.
- Fuzz targets for the record of a challenge and for its state machine, and benchmarks of a full challenge.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
