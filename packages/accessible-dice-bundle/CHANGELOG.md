# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/accessible-dice-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `accessible_dice()` takes `texts`, the words of the lists to translate in a live roll, and `FaceDescriber::texts()`
  gives the table.

### Changed

- Past 20 dice, the announcement of an instruction gives how many there are and the total, without naming each:
  `100d6: 100 dice. Total 350.` A roll of the tower whose detail was cut says that its dice are too many to list.

### Fixed

- Rolls that fall together are all announced, in order: only the last one was, and the others were never heard nor
  shown. The voice no longer cuts a result to start the next; clearing the box silences it, as does taking the form out
  of the page.
- The result stays when the form is taken out of the page and put back at once: its region came back empty.
- An emptied modifier counts as zero: the roll was refused, although the field is optional.
- The whole numbers a number field accepts, `02`, `2.0` or `1e1`, are read as such by the server and by the expression
  shown: the server refused them, and the page showed one die for `1e1`.
- A negative total is announced with the minus sign, U+2212, on the page as in PHP, and so are a negative die, a
  negative number in a list and the value of a face: a screen reader may leave a hyphen out, and say 3 for −3.
- `accessible_dice()` with a `locale` writes the whole form in that language, and says so in its `lang`: its legend,
  labels and buttons stayed in the language of the page, and the voice read the result with its accent.
- The expression follows the fields when the form is reset: it kept the former choice until the next change.
- Without its script, the form no longer shows the buttons, the expression and the box that only the script makes work.
- The box that reads the results aloud is not shown by a browser that cannot speak: ticking it did nothing.
- A roll that gives a text says it in the language of the page as it falls: the translation key, `gem.ruby`, was said
  until the page was loaded again. A face the form does not name takes its name from the tower.
- The colours of the faces show under a content security policy that refuses inline styles: the colour is an attribute
  of the shape, now an `svg` element, in place of a `style` attribute.
- A name or a text that holds a placeholder, such as `%roll%`, is said as it is in a live roll: it repeated the result.

## 0.1.10-alpha - 2026-12-29

### Security

- Requires `tilttek/dice-bundle` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.9-alpha - 2026-12-26

### Security

- Requires `tilttek/dice` 0.4.0-alpha and `tilttek/dice-bundle` 0.4.0-alpha, their latest security releases; earlier
  versions are no longer accepted.

## 0.1.8-alpha - 2026-12-22

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.
- Requires `tilttek/dice-bundle` 0.3.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.7-alpha - 2026-12-18

### Added

- `RollAnnouncer::line()` and the Twig function `accessible_dice_line()`: a roll on one line of text, for the page and
  screen readers alike — the dice, the modifier and the total, both with their sign, a negative one with the minus
  sign (U+2212) a screen reader says as "minus": `1d4-5: 2, modifier −5, total −3.` A total of zero is written `0`.

### Changed

- The package is now called `tilttek/accessible-dice-bundle`, as its class `TilttekAccessibleDiceBundle` and its type
  `symfony-bundle` say: its namespace is `Tilttek\AccessibleDiceBundle\`, its assets `@tilttek/accessible-dice-bundle`
  and its Stimulus controller `tilttek--accessible-dice-bundle--dice`. `tilttek/accessible-dice` is no longer released;
  there is no alias.
- The form announces the rolls of `tilttek/dice-tower-bundle`, the new name of `tilttek/dice-tower`: it listens to
  `tilttek--dice-tower-bundle--tower:drop` on the window.

### Security

- Requires Symfony UX 3.9 (`symfony/stimulus-bundle`), for its hardening of the requests the components answer; earlier
  versions are no longer accepted.

## 0.1.6-alpha - 2026-12-01

### Changed

- The browser suite installs its own Stimulus from the npm lock file of `tests/Browser` and runs with
  `composer test:browser` in the monorepo: it no longer looks for the browser dependencies of the PHIL UX kit, which
  the published archive of the kit leaves out, and no longer skips its four tests.

### Security

- Requires `tilttek/dice-bundle` 0.2.4-alpha, which refuses a `twig/twig` older than 3.31.1, whose sandbox checks the
  policy in more places; earlier versions are no longer accepted.

## 0.1.5-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.1.4-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `twig/twig` 3.31, `symfony/stimulus-bundle` 3.8,
  `symfony/translation-contracts` 3.8.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.1.3-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 and `tilttek/dice-bundle` 0.2 required: 0.1 of each is no longer accepted.

### Fixed

- Two forms of a page no longer share their identifiers, which the labels, `aria-controls` and `aria-describedby`
  point to: `accessible_dice()` and `AccessibleDiceExtension::view()` take a null `id` by default, and each form drawn
  without one gets `tilttek-accessible-dice-` and a random suffix. An `id` given is a letter, then up to 63 letters,
  digits, `_` or `-`; any other is refused with `InvalidChoice`. `ext-sodium` is required for the suffix.

## 0.1.2-alpha - 2026-11-17

### Changed

- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.1.1-alpha - 2026-11-14

### Changed

- `tilttek/dice-bundle` 0.2 accepted as well as 0.1.
- `tilttek/dice` 0.2 accepted as well as 0.1.

## 0.1.0-alpha - 2026-11-12

### Added

- `TilttekAccessibleDiceBundle` and its configuration: the standard dice offered, the custom dice offered, how a result
  is announced — politely by default —, and the translation domain of the labels of the faces; `TilttekDiceBundle`
  required, whose custom dice and limits the form uses.
- `AccessibleDice`: the dice offered as `DieChoice`s, standard by their sides and custom by their name, and the
  expression of a choice — a die among those, from one to the dice limit of them, and a modifier from -1000 to 1000 —,
  `InvalidChoice` for any other.
- `FaceDescriber` and `FaceDescription`: each face of a custom die by its label, then its shape and its value in words;
  the labels of every face for the controller.
- `RollAnnouncer`: a roll in one sentence, every die by its label or value, a die that did not count said so, then its
  total or what it gave, the roller's name first when given; `Words`, through the translator or in English;
  `Politeness`.
- Twig: `accessible_dice()`, `accessible_dice_announcement()` and `accessible_dice_faces()`; the form, its dice as
  large choices, the faces of the custom dice described, how many and the modifier with buttons on each side, the
  expression they make, an opt-in to hear the results, and a live region; translations in English and French.
- The Stimulus controller: the expression shown as the choice changes, how many dice stepped, the result announced
  in the live region, each roll of a dice tower on the same page announced, reading aloud only when asked, and the roll
  moving only without a request for reduced motion; its stylesheet, with targets of 48 pixels at least and the shapes
  of the faces.
- A browser suite with Panther, run apart.
- Documentation: installation, configuration, the form, accessibility, extension points, testing and reference.
- Community files: contribution guide, code of conduct, security policy and MIT licence.
