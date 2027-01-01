# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/badges` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.5.0-alpha.

### Security

- Erasing a member also takes their name out of the decisions they made on others' claims: `ClaimStore::eraseMember()`
  writes `erased:member` as the reviewer. An application's own store does the same; run it again for the members
  already erased.
- `Gallery::alsoHeldBy()` no longer names the members who show a hidden badge, unknown there like a draft, nor anyone
  when the site closed the catalog.
- `BadgeSets::progress()`, `record()` and `overview()` no longer give the code of a hidden badge the member has not earned:
  `SECRET-1`, `SECRET-2`… stand for these badges among the missing ones and in the definition of the set, and
  `BadgeSets::isSecret()` tells them apart. `overview()` leaves out a set whose badges are all hidden and not earned. See
  [Hidden badges](doc/sets.md#hidden-badges).
- `Badges::erase()` withdraws the consents and the profile first: an erasure stopped halfway left the applications the
  member had allowed able to read their badges until it was taken up.
- `Badges::readFor()` leaves the draft badges out: an application a member of the team had allowed could read the code
  of a badge not yet published.
- **Breaking:** `Claims::approve()` and `Claims::refuse()` raise `ClaimRefused` when the reviewer is the candidate or
  the nominator: another person decides.
- Two gestures at the same moment no longer show again a badge the member has just hidden: `show()`, `hide()`,
  `feature()` and `entitle()` change the profile in one step. **Breaking** for a store of your own: `ProfileStore`
  declares `update()`.

### Added

- `ScanCodes` gives a badge by a code everyone scans at an event: one code per badge, accepted between the dates of its
  `ScanWindow`, once per member, with nothing stored. See [By a scan code](doc/awarding.md#by-a-scan-code).
- A `distinct` criterion counts the different values of a context entry among the activities it accepts: places, days,
  weeks. `Criterion\Distinct` and `Criterion\Marker`.

### Changed

- **Breaking:** `ClaimStore` gains `ofMember()`, for an export.
- **Breaking:** `ProgressStore` gains `ofMember()`; `Badges::contributions()` and `Contribution::toArray()` are new.
- **Breaking:** `Contribution` carries a `mark`, and the store keeps it; `ProgressStore` and `Criterion\Reading` gain
  `distinct()`.
- **Breaking:** `GrantStore` gains `grants()`, the consents with their dates; `Badges::grants()` reads them. A consent
  given again keeps its first date in memory too.

### Fixed

- `Claims::pending()` starts again from the oldest claim when the one it is asked to follow was erased: the queue no
  longer looks finished.
- A claim is approved with its award or not at all: when the last place went meanwhile, or the process stopped, the
  claim stayed approved and the member never got the badge. **Breaking** for a store of your own: `ClaimStore` declares
  `decideWith()`.
- A badge both limited and opened against points takes the member's place before it spends: when the last place went
  meanwhile, the points were spent and no badge given.
- A badge withdrawn and earned again can be told from the first time: `Award::occurrence()` names each award, and an
  observer recognises a notice by it. By badge, member and number, as the guide said, it took the new award for the old
  one and did nothing.
- A rebuild tells only what it changed: a badge lost and earned again, or a repeatable badge one of whose awards had
  been cancelled, was told as withdrawn and earned once more at each rebuild. `tilttek/activity` 0.2 is now required.

## 0.4.2-alpha - 2026-12-29

### Changed

- Requires `tilttek/sets` 0.4, the minor version released with it, and no earlier one.
- The development requirements name `phil/bench`, which runs the benchmarks.

## 0.4.1-alpha - 2026-12-22

### Changed

- `Badges::overview()` reads the member's awards once, no longer once per badge of the catalog.

## 0.4.0-alpha - 2026-12-15

### Added

- Requests and nominations (GP1, GP2, v1-125): `Claims`, a review queue for both. A member requests a `requestable`
  badge with a justification and, at need, the reference of a file; a peer nominates another member for a `nominable`
  badge with a note. A person approves — the badge is then awarded by hand, its cause `claim:<id>` — or refuses, saying
  why; never a count of votes. One pending claim per member and badge, no self-nomination, no nomination again after a
  refusal, at most 3 pending nominations per nominator and 20 per badge by default. `Claim`, `ClaimKind`,
  `ClaimStatus`, `Contract\ClaimStore`, `Store\InMemoryClaimStore` and its contract in tests, `ClaimRefused`,
  `UnknownClaim`.
- Badges against earned points (v1-123): a badge's `price` — an amount, a currency, `gesture` or `automatic` —, read by
  `Unlocks` through `Contract\Wallet`. By a gesture, `unlock()` spends the points once per badge and member and awards
  the badge; automatically, `sweep()` awards each badge whose price the points earned reach, without spending them. A
  badge with a price is not repeatable.
- Badges for the first members (v1-124): a badge's `limit`, the site's choice. Once as many members hold it, an award by
  hand raises `LimitReached` and the activity awards it to no one else. `Badges` and `BadgeProjection` count through
  `Contract\Holders`, a new optional argument; `Badges::awardable()` says whether a badge may be awarded now.
- The public catalog (SX15, v1-122): `Gallery::catalog()`, the published badges that are not hidden, visible without an
  account unless the site closes it.
- They have it too (GP18): `Gallery::alsoHeldBy()`, by page, the members who hold a badge and show it, read through
  `Contract\Earners`, which `Store\InMemoryProfileStore` implements.
- Comparing with a friend (SX9, v1-121): `Comparisons::compare()`, the badges both show, only the member shows, only the
  friend shows; the friends come from `Contract\Friends`.
- `Catalog::fromArray()` reads `limit`, `price`, `requestable` and `nominable`.

## 0.3.0-alpha - 2026-12-11

### Added

- Sets of badges on `tilttek/sets`. A badge names its `set`; the catalog declares each `BadgeSet` — its version,
  whether it is additional, and the tiers and rewards of `tilttek/sets` —, and `Catalog::definition()` gives its
  definition: its published badges, in the catalog's order. `BadgeSets` defines the sets, reads and records a member's
  progress in them, and says whether the member completed every set that is not additional. `SetRecorder`, an
  `AwardObserver`, records the set of each badge the projection awards. A completion is recorded once and stays when
  the set grows; a set changed under the same version is refused by `tilttek/sets`.
- Archived badges: `Badge::$archived`. An archived badge is no longer awarded, by the activity or by hand, nor required
  by its set; those who hold it keep it and may still show it, feature it and wear it; the members who do not hold it no
  longer see it in their overview. `Census::assertRemovable()` refuses a next catalog that leaves out a badge someone
  holds: archive it instead.
- Draft badges: `Badge::$draft`, and `Contract\Team`, given to `BadgeProjection` and `Badges`. A draft is earned, by
  the activity or by hand, and seen by the members of the team only; to anyone else it is a badge the catalog does not
  hold. It is in no showcase, no set and no rarity. Without a team, no one earns a draft.
- Rarity: `Census`, `Rarity` and `RarityScale`. The share of the members active over the period — 30 days by default —
  who hold a badge, to one decimal, shown from 20 active members and 5 holders on, with the labels the site declares
  under each share. The application counts through `Contract\Holders`; `Store\InMemoryHolders` counts in memory, from
  `InMemoryAwardStore::holders()`.
- `Catalog::fromArray()` reads `set`, `archived` and `draft` for each badge, and the sets as a third argument.
  `Catalog::published()`, `sets()`, `set()` and `inSet()`; `Badge::isPublished()`; `Exception\UnknownBadgeSet`.
- `InvalidBadge::because()` takes the exception that caused it.

## 0.2.0-alpha - 2026-11-14

### Changed

- A notice of the projection can no longer be lost when the observer fails. `AwardStore` keeps the notice each award
  is owed: an award earned by the activity is kept with its notice due until `markDelivered()`, listed by
  `undelivered()`; an award withdrawn by `withdraw()` leaves the awards held but stays, listed by `withdrawn()`, until
  the observer was told and `remove()` deletes it. A store written for 0.1 implements these four methods; `of()` leaves
  out the withdrawn awards, and `forgetDerived()` returns only the awards held whose notice was given.
- `BadgeProjection` gives the notices a member is owed before evaluating their activity or cancellation, so that the
  request repeated after a failure, or the next catch-up, tells the observer again, and a rebuild announces an award
  whose first notice was never given. The observer is told at least once, and must be idempotent.
- `AwardStore::withdraw()` is one atomic step that always leaves the notice of the withdrawal due, and returns true,
  for an award the member holds, even when the award's own notice is still due: that notice may be under way in
  another process. `markDelivered()` leaves the notice of a withdrawal due. The observer may thus be told of the
  withdrawal of an award it was never told of.
- `Badges::award()` no longer returns an award the store did not keep. When an award made at the same moment took the
  number, a badge that is not repeatable returns the award kept, and a repeatable badge takes the next number, at most
  `Badges::AWARD_ATTEMPTS` times.
- `Badges::share()` shares the award of the highest number, rather than the one whose activity is dated last.

### Added

- `BadgeProjection::deliver()`: every notice a member is owed given to the observer, to resume after a failure.
- `AwardConflict`, raised when other awards took the number of a repeatable badge awarded by hand at every attempt.
- The delivery of the notices documented: at-least-once delivery, idempotent observers and resuming.

## 0.1.0-alpha - 2026-11-11

### Added

- `Badge` and `Tier`: a badge's code, name and description — texts or translation keys —, image, criterion, and whether
  it is repeatable, hidden or revocable; the series and rank that link the badges of a tier.
- `Criterion`, `Leaf`, `Reading` and `Scope`: a criterion as a tree whose leaves read the activity by path; the verbs
  by pattern, the context conditions and the period of the activities a leaf reads.
- `Count`, `Total`, `Streak`, `Measure`, `Manual` and `AtLeast`: a number of activities and first times, a total of
  their quantities, days in a row in the catalog's timezone, a value the application measures through `Measures`, an
  award by hand, and a combination of all or some criteria.
- `CriterionReader` and `Catalog`: criteria and badges from plain values, as a configuration holds them, every code and
  rank of a series once, paths of at most 64 bytes, the verb patterns the badges read and the series by rank.
- `Progress`: how far a member is towards a badge, the value shown at most the target, and how many times the target is
  reached, once at most unless the badge is repeatable.
- `Contribution`, `Award`, `Standing`, `Profile`, `Showcase` and `Erasure`: what an activity brings to a criterion, a
  badge held with its number, moment, cause and whether it was awarded by hand, where a member stands with a badge,
  what they show, what anyone may see, and what erasing them removed.
- `ProgressStore`, `AwardStore`, `ProfileStore` and `GrantStore`, with their implementations in memory: contributions
  written once per badge, path and activity and removed with their activity, awards once per number, profiles removed
  when empty, consents given and withdrawn; what a rebuild forgets, and the erasure of a member. The implementations in
  memory empty themselves with `reset()`, for a long-running process.
- `Evaluator`: a member's progress read from the contributions kept and the application's measures.
- `BadgeProjection` and `AwardObserver`: a projection of `tilttek/activity` that brings each activity to the leaves that
  accept it, awards a badge when its target is reached and again for a repeatable badge, at most
  `MAX_AWARDS_PER_ACTIVITY` awards (10, or the bound given) for one activity, withdraws a revocable badge
  when its activity is cancelled, leaves a badge held by hand as it is, and forgets the contributions and derived awards
  of a period before a rebuild without announcing again the awards earned again. `BadgeProjection::clearReplay()`
  forgets what the last reset kept for its replay.
- `Badges`: awards, progress and the overview that leaves out the hidden badges not earned, manual awards and their
  withdrawal, the badges shown, the showcase of a limited size, the title, sharing through a `ShareChannel` at the
  member's request, the consents of other applications and their reading, and the erasure of a member.
- `BadgesException`, implemented by `InvalidBadge`, `UnknownBadge`, `NotEarned` and `AccessDenied`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
