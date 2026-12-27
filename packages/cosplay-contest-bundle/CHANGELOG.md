# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/cosplay-contest-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `TilttekCosplayContestBundle` and its configuration `tilttek_cosplay_contest`: the entity manager, the services of the
  application, the secret of the votes and the layout.
- `DbalShowStore`, the contests on Doctrine: each change of a contest waits for the one before.
- The pages where a member enters a contest, alone or in a group, corrects the entry, leaves it or withdraws it.
- The settings of a contest, its divisions, its entries and their CSV file, and its judges.
- The running order, drawn from a seed, changed by hand and published with its times.
- The grid of the judges on `phil/proposal-review`, and the entries they leave to the others; a judge reads which
  entries refuse photos, never why.
- The vote of the public, one a badge, by its QR code or its code typed.
- The awards, read by the organisers, then announced with the celebration of the UX kit.
- The ports `ContestAccess`, `ContestantDirectory`, `BadgeReader`, `MusicLibrary` and `ShowStore`.
- The events `EntryRegistered`, `EntryPromoted`, `EntryWithdrawn`, `RunningOrderPublished` and `AwardsAnnounced`.
- The agreement of a minor's guardian to the photos, confirmed by the organisers before any photo is allowed.
- A refusal when somebody changed the entry or the settings since the form was opened.
- A line in the log for a listener that fails: the change is kept, and the member is answered.
- The export and the erasure of a member through `phil/privacy-bundle`.
- The texts of the pages in English and in French.
