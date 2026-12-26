# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/in-character-mail` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

A store of the application keeps `Letter::$leftUnanswered`.

### Added

- `InCharacterMail::awaitingAnswer()`: the letters that reached a character of the game master and that nobody has
  answered yet, in the order they arrived.
- `InCharacterMail::leaveUnanswered()`, `Letter::leftWithoutAnswer()` and `Letter::$leftUnanswered`: the game master
  files a letter as read, without an answer. Its writer is not told, and the game master may still answer it.

## Unreleased

The next version is 0.2.1-alpha.

### Security

- `withdraw()` takes out a correspondent enrolled again whose letter, on its way, held or lost, already bore their
  earlier withdrawal: it was refused, and the member stayed in the campaign, for good when the letter was lost.

## 0.2.0-alpha - 2026-12-16

A store of the application keeps `Letter::$withdrawnRecipients`.

### Security

- `withdraw()` takes the correspondent off the letters still on their way to them, held ones included: such a letter
  no longer reaches them once its day comes, even if they are enrolled again. `Letter::$withdrawnRecipients`,
  `reaches()` and `withdrawnFrom()`; the inbox, `view()`, `open()`, `solve()` and answers share the check (audit T-17).
- A refusal no longer tells a member that a letter exists: `view()`, `open()` and `solve()` throw
  `Exception\LetterNotFound` for a letter the member does not read, as for one that does not exist; `send()` refuses an
  answer to either with the same `Exception\NotAllowed`; `intercept()`, `release()`, `reschedule()` and `lose()` answer
  a member other than the game master of the letter's campaign with `Exception\LetterNotFound`, without naming the
  campaign. `letter()` stays the lookup of the application (audit T-75).

## 0.1.0-alpha - 2026-12-11

### Added

- `Campaign`: a campaign, its game master, the day its story has reached, and how many days of the campaign a letter
  takes to arrive.
- `Correspondent`: a member who writes as the character they play, linked to its sheet.
- `Letter`, `LetterStatus` and `Interception`: a letter as the game master reads it, posted, intercepted or lost, with
  its seal, its cipher, its readers and its revision.
- `LetterView`: a letter as one member reads it.
- `InCharacterMail`: create campaigns and move their days on; enrol and withdraw correspondents; send letters signed by
  a character, to correspondents and to the characters of the game master, as answers or in cipher, only once the
  writer was told the game master reads every letter; read inboxes, outboxes and letters as each member may; open and
  solve letters; intercept, release, delay, hasten and lose letters on their way, their writer never told.
- `Contract\GameCipherInterface`, the game ciphers the application gives.
- `Contract\MailStoreInterface`, which saves a campaign or a letter only over the revision it was read at, and
  `Store\InMemoryMailStore`.
- `Exception\MailExceptionInterface`, `Exception\InvalidMail`, `Exception\MailConflict`, `Exception\NotAllowed`,
  `Exception\CampaignNotFound` and `Exception\LetterNotFound`.
- A fuzz target, `mail`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
