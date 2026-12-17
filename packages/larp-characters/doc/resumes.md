# LARP résumés

A player keeps a résumé of the games they played, ran or played a non-player character in. Nobody else reads it until
they consent: to the teams of the games they name, such as one they apply to, or to everyone, such as on a public
profile through phil/profiles-bundle.

```php
$resume = PlayHistory::of('marie')
    ->withRecord(new PlayRecord('Passes', 2024, PlayRole::Player, 'Aldric'))
    ->withRecord(new PlayRecord('Embers', 2025, PlayRole::NonPlayer, 'The ferryman', hidden: true))
    ->sharedWithTeamsOf($now, 'mountains');

$resume->readBy(Reader::person('marie'));        // every record
$resume->readBy(Reader::teamOf('mountains'));    // the records not hidden
$resume->readBy(Reader::anybody());              // none
$resume->private();                              // the consent taken back
```

- A record holds the title of the game, the year, from 1950 to 2200, the role — `PlayRole::Player`, `NonPlayer` or
  `Organiser` —, perhaps the character, and whether it is hidden. A résumé holds 500 records at most, newest year
  first.
- `Sharing::Nobody` is the default. `sharedWithTeamsOf()` names 1 to 50 games whose teams read the résumé, in place of
  those named before; `sharedWithEveryone()` opens it to all. Both keep the moment of the consent; `private()` takes it
  back at once.
- The owner reads every record; the others read none without consent, and never a hidden one.

The site says who reads, from its own session; the résumé decides what they see. `PlayHistoryCodec` keeps it with its
consent, as [the stored forms](storage.md) show.
