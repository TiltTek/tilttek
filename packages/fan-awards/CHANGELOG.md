# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/fan-awards` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

**When upgrading**: a store of the application implements `AwardStore::replaceCandidate()`, keeps `Nominee::$withdrawn`
with the title, and lets `saveCount()` replace the count of the same phase.

### Added

- `FanAwards::correct()` and `withdrawTitle()` change or remove the title and the reference of a nominee, in every phase
  and in the published counts, apart from the ballots. Erasing a voter left the title they had written in, and nothing
  could correct it.
- The documentation says that a proposed title is public and a ballot is not, with a sentence to show beside the field.

## 0.2.1-alpha - 2026-12-29

### Fixed

- A final of 100 tied nominees that also offered "no award" had 101 options, one more than `phil/poll` takes: no ballot
  was accepted, the phase could not be closed, and the edition stayed in its final. A category whose final offers "no
  award" now takes 99 nominees, `Refusal::TooManyCandidates` beyond, so that "no award" always keeps its place.
- An edition already stopped there goes on: `FanAwards::finalOptions()` gives its 100 finalists without "no award".

## 0.2.0-alpha - 2026-12-26

### Changed

- `FanAwards::advance()` takes the phase to close, `advance('2027', Phase::Nomination)`: an organiser's form sends the
  phase it showed, a scheduled task the one it plans to close.
- A store of the application implements `Contract\AwardStore::exclusively()`, which runs one work of an edition at a
  time, in a transaction.

### Security

- A ballot accepted is always counted: `vote()`, `propose()` and `advance()` run one at a time per edition, the phase
  read again under the lock. A ballot cast during the count was accepted and left out of it, and one written as the
  phase closed was lost (audit C18).
- `advance()` asked twice closes one phase: the second call is refused with `Refusal::WrongPhase` before any count,
  where it closed the next phase before anyone voted (audit C19).

## 0.1.0-alpha - 2026-11-26

### Added

- `Edition`, `Category`, `Nominee` and `Phase`: an edition of 1 to 50 categories, with a semifinal or not; per category,
  1 to 10 nominees on a nomination ballot, 2 to 20 semifinalists, 2 finalists to the semifinalists, a ranked final
  method of `phil/poll` and "no award" or not; nominees keyed for the ballots, `no-award` reserved.
- `FanAwards`: editions created in their draft, nominees proposed before and during the nominations, ballots of the
  nominations — 1 to the category's count — and of the semifinal — one — with nominees written in, and ranked final
  ballots; one ballot per voter, category and phase, replaced until the phase ends; the first nominees of an open
  category written in one by one.
- Eligibility: `Contract\NomineeEligibility`, asked of every nominee proposed or written in, its reason given to the
  voter, and `Contract\VoterEligibility`, never a payment nor a purchase, with `Eligibility\AnyNominee` and
  `Eligibility\AnyVoter`; at most 100 nominees per category and phase.
- `advance()`: each voting phase counted by `phil/poll` — the count of choices for the nominations and the semifinal,
  the category's ranked method for the final —, shortlists within their size with ties at the edge included and
  nominees without votes left out, phases of fewer than two options passed on without a vote.
- `PhaseCount` and `Results`: the winners, several when tied, none when "no award" holds the first place alone or
  nobody voted; `preview()` for the organisers once counted, `results()` for everyone once announced, with the detailed
  count of every phase.
- `erase()`: a voter forgotten on their ballots, which stay, anonymous, in the counts.
- `Contract\AwardStore`, with `Store\InMemoryAwardStore`.
- Exceptions under one `FanAwardsException` interface: `AwardRefused` with its `Refusal`, `UnknownAward` and
  `InvalidAward`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
