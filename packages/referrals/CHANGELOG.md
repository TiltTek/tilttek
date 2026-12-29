# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/referrals` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.4-alpha.

### Security

- The documentation gives the order of an erasure, the referrals before the points, and an eraser for
  `phil/privacy-bundle` to copy: in the other order, a reward asked again between the two credited the erased member
  anew.

### Fixed

- A reward in a currency `tilttek/points` does not know is refused before the referral is settled: it took a place of
  the referrer's cap first.
- The documentation says that `P1D` is a calendar day and `PT24H` 24 hours.

## 0.1.3-alpha - 2026-12-16

### Changed

- Requires `tilttek/exchange` 0.4 and `tilttek/points` 0.4, the minor versions published on 2026-12-15, and no earlier
  ones.

### Security

- Requires `tilttek/exchange` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/points` 0.4.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.2-alpha - 2026-12-11

### Changed

- Accepts `tilttek/points` 0.3, released beside this version, as well as 0.2.
- Accepts `tilttek/exchange` 0.3, released beside this version, as well as 0.2.

## 0.1.1-alpha - 2026-12-01

### Security

- Requires `tilttek/exchange` 0.2.2-alpha, which writes the points and the line of the journal in one transaction and
  counts the allowance again once the points move; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-11-26

### Added

- `Referrals`: a member's random referral code, drawn once and drawn again when the store finds it taken; a newcomer
  referred through it; the reward in points of `tilttek/points` on both sides, never money, a commission or a
  discount.
- The reward paid only once the newcomer has made a first real action at or after the referral, told by
  `Contract\FirstActions`, never at sign-up; `Refusal::NoFirstAction` otherwise.
- The guards of `tilttek/exchange`: no referral of oneself, nor of another account `Contract\SamePerson` tells is the
  same person, asked again at the reward; a referrer's seniority and a newcomer's window, read through the
  `MemberSince` port of `tilttek/exchange`, off until set; one referral per newcomer.
- Points given once: the referral settled in one step of the store, which keeps the amounts paid, and each side's
  movement written under a key built from the referral's random identifier, so that a reward asked again, or by two
  processes at once, pays nothing more.
- The cap of `Terms::$maxRewards` referrals that reward a referrer, ever, held when two newcomers act at once; past
  it, the newcomer still receives their points; `remaining()`.
- `Terms`: the points of each side, the cap, the currency, the issuance account and the guards on dates, with their
  bounds.
- `ReferralCode` in Crockford's base 32, read back as a person copies it; `ReferralId`; `Referral`, `ReferralStatus`,
  `Reward` and `FirstAction`, moments in UTC.
- Reading: `referralOf()` and `referralsOf()`, oldest first, at most 100 at once.
- Erasing a member: their code and pending referrals as a newcomer deleted, `erased:member` in their place in the
  others, so that no referral links them to anyone.
- `Contract\ReferralStore` with `Store\InMemoryReferralStore`, `Contract\NoSamePersonSignal`.
- Exceptions under one `ReferralsException` interface: `ReferralRefused`, `UnknownReferralCode`, `ReferralConflict`
  and `InvalidReferral`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
