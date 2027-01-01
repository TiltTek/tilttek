# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/dice-probability-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.4-alpha.

### Changed

- The numbers follow the language of the page: `16,67 %` in French.
- The development requirements name `symfony/translation-contracts`, which a test uses.

### Fixed

- A probability that is possible is never written `0.00 %`, nor one that is not certain `100.00 %`: the table says
  "less than 0.01 %" and "more than 99.99 %". The chart no longer rounds its values.
- The chart of a roll of more than 366 values shows them all, neighbours grouped in one bar: the lowest values were left
  out without a word.
- An expression without probabilities says why in the language of the page, whatever refused it: the English words of
  the libraries, settings included, were shown to the player.
- The margin of an estimate is rounded up, and holds "about" 19 times out of 20: rounded to the nearest, it could be
  narrower than the computation gives.
- The documentation and the comment of the Flex recipe install the recipes of the kit one at a time, and the
  documentation says that `symfony/http-client` is needed: the command named several at once, which `ux:install`
  refuses.

## 0.2.3-alpha - 2026-12-29

### Security

- Requires `tilttek/dice-bundle` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.2-alpha - 2026-12-26

### Changed

- Accepts `phil/rate-limit` 0.2, the minor version its main branch opens, as well as 0.1.3.

### Security

- Requires `tilttek/dice` 0.4.0-alpha and `tilttek/dice-bundle` 0.4.0-alpha and `tilttek/dice-probability` 0.2.1-alpha,
  their latest security releases; earlier versions are no longer accepted.
- The limit `reused` of `tilttek_dice` bounds the rolls of an estimate too.

## 0.2.1-alpha - 2026-12-22

### Changed

- The alert of an expression without probabilities takes the `danger` variant of the new `Alert` of
  `phil/ux-kit-bundle`, which replaces `destructive`; it has no `status` role of its own any longer, since the region of
  the results already announces it.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.
- Requires `tilttek/dice-bundle` 0.3.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-18

### Added

- `DiceStatistics::duels()` and `combinations()`, and the Twig functions `tilttek_dice_duels()` and
  `tilttek_dice_combinations()`: named expressions rolled two by two, and the combinations of faces behind a total. A
  total of more combinations than `max_outcomes` is refused with `TooManyCombinations`, its reason
  `refusal.combinations` translated.

### Changed

- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.
- Accepts `tilttek/dice-probability` 0.2, the minor version its main branch opens, as well as 0.1.4.

### Security

- Refuses `symfony/ux-twig-component` before 3.9.1 when installed: the security release of Symfony UX of 2026-12-16
  pairs it with the patched `symfony/ux-live-component`, which requires it, and earlier versions are no longer accepted.
  `symfony/ux-twig-component` has no advisory of its own; the advisories of `symfony/ux-live-component` it goes with:
  `CVE-2026-152708`, `CVE-2026-152709`, `CVE-2026-152722`, `CVE-2026-152727`, `CVE-2026-152733`, `CVE-2026-152734` and
  `CVE-2026-153407`.
- Refuses `symfony/http-foundation` before 8.2.2 when installed: the package runs it when the application has it, and
  the security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer
  accepted. The advisories fixed: `symfony/http-foundation` `CVE-2026-149603` (high), `CVE-2026-149628` (high),
  `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` and
  `CVE-2026-150267`.
- Requires `phil/rate-limit` 0.1.3-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/dice-bundle` 0.3.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.5-alpha - 2026-12-16

### Security

- Refuses `symfony/ux-live-component` before 3.9.1 when installed: the security releases of Symfony UX of 2026-12-16 fix
  the advisories on the earlier versions, which are no longer accepted. The advisories fixed:
  `symfony/ux-live-component` `CVE-2026-152708`, `CVE-2026-152709`, `CVE-2026-152722`, `CVE-2026-152727`,
  `CVE-2026-152733`, `CVE-2026-152734` and `CVE-2026-153407`.

## 0.1.4-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/stimulus-bundle`, `symfony/ux-live-component`, `symfony/ux-twig-component`), for its
  hardening of the requests the components answer; earlier versions are no longer accepted, even where they are
  optional: the conflict rises from 3.8.1 to 3.9.

## 0.1.3-alpha - 2026-12-01

### Security

- Requires `tilttek/dice-bundle` 0.2.4-alpha, which refuses a `twig/twig` older than 3.31.1, whose sandbox checks the
  policy in more places; earlier versions are no longer accepted.
- The key of the computation rate limit is a digest of the client network under a key that HKDF-SHA256 derives from
  `kernel.secret` with the label `ComputationThrottle::KEY_USAGE` (`tilttek_dice_probability.computation_limit`), no
  longer under `kernel.secret` itself: a digest that another use of the application's secret makes never names a
  limiter. The counts kept before the update start again from zero.

## 0.1.2-alpha - 2026-11-25

### Security

- `symfony/ux-live-component` and `symfony/ux-icons` older than 3.8.1, `symfony/ux-twig-component` older than 3.8 and
  `twig/twig` older than 3.31.1 refused, for the security fixes of those versions.
  `<twig:TilttekDiceProbability:Distribution>` is tested under LiveComponent 3.8.1: computed again when it is reached by
  its name, refused by its class, and not drawn when a 422 is thrown before its action is called.

## 0.1.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `twig/twig` 3.31, `symfony/ux-twig-component` 3.8,
  `symfony/ux-live-component` 3.8, `symfony/stimulus-bundle` 3.8.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.1.0-alpha - 2026-11-20

### Added

- `TilttekDiceProbabilityBundle` and its configuration: explosion depth, work limit, samples, seed and roll limit of
  the estimates, the most dice of an expression and values of a distribution, rounding of divisions, subdirectory of
  the UX kit's recipes, work of the search of groups, and rate limit of the component; `TilttekDiceBundle` required,
  whose custom dice and limits the probabilities use. The defaults hold a request to a fraction of a second.
- `DiceStatistics`: the distribution of an expression written as text, two expressions compared, an event on a set of
  dice, in the notation of a locale, with the configured rounding or another; `Rounding`; `TooManyOutcomes` for a
  distribution of more values than the bundle draws.
- `GroupSearch`: the steps of the search of the groups an estimate looks for, `6d6g10`, weighed before any die is
  rolled — exhaustive up to 12 dice, greedy beyond, the worst count for a computed or exploding set, `repeat()` and
  every branch counted —, and `GroupsTooCostly` past `group_work_limit`: `12d6g12` and `10d10g10` are refused at once.
- `Refusal`, implemented by `GroupsTooCostly`, `TooManyOutcomes` and `Throttled`: the key and the parameters of the
  reason of a refusal in the `tilttek_dice_probability` domain, translated in English and French.
- Twig: `tilttek_dice_distribution()`, `tilttek_dice_versus()`, `tilttek_dice_probabilities()`, the
  `tilttek_dice_fraction` filter, whose reduction is bounded — terms of up to 18 digits on native integers, longer ones
  by `ext-gmp` or not at all, `digits` between 1 and 60 —, and `tilttek_dice_probability_kit()`; the templates of a
  summary, a bar chart hidden from assistive technologies and a table that is always there, with the comparison of two
  expressions, the estimates and their margin, and the share of explosions cut at their depth, in cards of the UX kit;
  translations in English and French.
- The Live Component `TilttekDiceProbability:Distribution`: an expression, a second one to compare it with, and what
  the chart shows, computed again as they are typed, in fields of the UX kit, the results announced politely and the
  errors said in its alert, a refusal of the bundle in its translated reason.
- The rate limit of the Live Component, on by default: `ComputationThrottle` counts each computation the browser asks
  for, 60 a minute per IPv4 address or IPv6 /64 in a sliding window of `symfony/rate-limiter`, keyed by a digest,
  failing closed; a cache pool or a factory of the application; the container refuses to compile without
  `symfony/rate-limiter` unless `rate_limit` is turned off.
- The screens drawn with the recipes `Alert`, `Card`, `Chart`, `Field`, `Input`, `RadioGroup` and `Table` of the PHIL
  UX kit, installed by the Symfony UX Toolkit, named in the subdirectory of its configuration or of
  `kit_subdirectory`: `KitComponents` and `KitSubdirectoryPass`.
- `group_work_limit` given to the `Settings` of `tilttek/dice-probability` 0.1.4 as well: its estimate counts the steps
  of the groups it actually searches and stops past the same limit, behind the weighing of `GroupSearch`.
- The rate limit of the Live Component refuses, in the `prod` environment, a cache pool local to each server, where a
  client could spend the limit once per server: `rate_limit.cache_pool` names a pool on a shared store, or
  `rate_limit.single_server: true` says the application runs on one server. The check is the `RateLimitGuard` of
  `phil/rate-limit`.
- The Flex recipe in `recipe/0.1`: the bundle and `config/packages/tilttek_dice_probability.yaml`, with the rounding
  and the rate limit of the component.
- Documentation: installation, configuration, statistics in PHP, templates, extension points, testing and reference.
- Community files: contribution guide, code of conduct, security policy and MIT licence.
