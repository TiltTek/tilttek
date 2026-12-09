# Registrations

## The contest and its divisions

```php
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;

$contest = new Contest(
    'spring',
    'Spring masquerade',
    [
        new Division('beginner', 'Beginner', capacity: 20),
        new Division('master', 'Master', maxStageSeconds: 180),
        new Division('group', 'Group', maxStageSeconds: 240),
    ],
    opens: new DateTimeImmutable('2027-03-01 09:00', $zone),
    closes: new DateTimeImmutable('2027-05-01 00:00', $zone),
    entriesPerPerson: 1,
    changeoverSeconds: 30,
);
```

- A contest has 1 to 20 divisions, each once, in the order they go on stage.
- A division takes 1 to 1 000 entries before it waitlists the next ones, or has no limit; it gives an entry 10 to
  900 seconds on stage, 120 by default.
- Registrations are open from `opens`, included, to `closes`, excluded; both are kept in UTC.
- A person is part of 1 to 10 entries; the stage takes 0 to 600 seconds to change between two entries.
- `Division::byExperience()` gives the divisions many contests use — beginner, intermediate and master — without
  limits. Each contest checks its own rules and declares its own divisions when they differ.

## An entry

```php
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;

$entry = Entry::of('e-17', 'beginner', ['u-201'], 'Aloy', 'Horizon Zero Dawn')
    ->withStageSeconds(90)
    ->withMusic('upload-88')
    ->withPhotos(PhotoConsent::Public);
```

- An entry has 1 to 20 contestants, each once: one for a solo entry, more for a group. They are the application's
  stable identifiers; names, pictures and files stay in the application.
- The character and the work are one line of 1 to 200 characters each.
- An entry starts with 60 seconds on stage, no music and no photo allowed. Its division sets the most it may ask.
- The music is the application's reference to the file handed in beforehand, or null.
- Identifiers are 1 to 64 ASCII letters, digits, `.`, `_` or `-`, from a letter or a digit.

## Photos

`PhotoConsent` says what an entry allows of the photos taken of it: `None`, `Contest` — shown to the jury and on the
screen of the hall — or `Public`. `withMinor($guardianConsent)` marks an entry with a minor among its contestants.

| Allowed | Minor | Guardian consents | `photosShown()` | `photosPublished()` |
|---|---|---|---|---|
| `None` | any | any | no | no |
| `Contest` | no | — | yes | no |
| `Public` | no | — | yes | yes |
| `Contest` or `Public` | yes | no | no | no |
| `Contest` | yes | yes | yes | no |
| `Public` | yes | yes | yes | yes |

## Registering

```php
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Status;

$registrations = Registrations::of($contest)
    ->register($entry, $now)
    ->register($other, $now);

$registrations->statusOf('e-17');          // Status::Registered or Status::Waitlisted
$registrations->registered('beginner');    // the registered entries, in the order they came
$registrations->waitlist('beginner');      // the entries waiting, first come first
$registrations->entriesOf('u-201');        // the entries a person is part of

$registrations = $registrations->withdraw('e-17');
```

- Registrations are immutable: `register()` and `withdraw()` give new ones.
- `register()` refuses with `RegistrationRefused` outside the window, for an entry already in, or for a contestant
  already part of as many entries as the contest allows; with `UnknownEntry` for an unknown division; with
  `InvalidCosplayContest` for an entry that asks more seconds than its division gives, or past 5 000 entries.
- An entry is registered while its division has room, and waitlisted once it is full.
- `withdraw()` of a registered entry registers the first entry waiting in its division; a withdrawn entry frees its
  contestants.
- `Registrations::restore()` rebuilds registrations as a stored form keeps them, without the window; it refuses a
  division holding more registered entries than its capacity, and names the place of the entry refused, as
  `entries[3]`.
