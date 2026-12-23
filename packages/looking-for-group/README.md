# tilttek/looking-for-group

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/looking-for-group/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/looking-for-group)

**The values of looking for group: posts of tables and players by system, language and place or online, with seats, safety tools and weekly availability compared across time zones.**

tilttek/looking-for-group is a plain PHP library of the values that finding players, or a table, is made of: a game
master's table with open seats, players looking for one, the systems, languages, place, safety tools and week each
names, and the criteria of `phil/listings` they become. `tilttek/looking-for-group-bundle` posts and searches them as
matchmaking of `phil/matchmaking-bundle` in a Symfony application, and keeps them in Doctrine DBAL.

- **By system.** A post names the systems of `tilttek/rpg-systems` it plays, each a key of 1 to 64 characters.
- **Seats.** A table has 1 to 20 open seats and a group 1 to 20 players; as criteria, a group meets only the tables it
  fits at, and a table only the groups that fit.
- **Languages, beginners and safety tools.** A post names its languages, says whether it is for beginners, and names
  the safety tools of `tilttek/table-safety` its table uses.
- **Time zones and availability compared.** A post and a search may give the slots of their week, each in its own
  time zone; two weeks are compared in UTC on the offsets of the week asked, a minute covered twice counted once.
- **Safety tools recommended or required.** `SafetyToolPolicy` says whether a table names a safety tool: optional,
  recommended — the form suggests one, the post goes through — or required.
- **Table templates.** A game master posts the same table again from a template, a ready-made introductory one
  included.
- **Campaigns and applications.** A post is a one-shot or a campaign, and an application carries a message of 1 to
  1 000 characters.
- **Discord forum.** A post becomes the body of a Discord webhook for a forum channel, with its tags, its area only
  and no ping.
- **Stores.** The details of each post and the message of each application are kept behind two contracts; the library
  ships stores in memory, and the bundle stores in Doctrine DBAL.

It keeps no state between calls and is safe in a long-running worker.

## Status

| Part | State |
|---|---|
| `Availability` and `WeeklySlot`: weeks in their time zones, compared in UTC on the offsets of the week asked | Implemented and tested |
| `TableDetails`, `Seats`, `PostKind` and their criteria | Implemented and tested |
| `Contract\TableDetailsStore`, read one by one or many at once, `Contract\ApplicationMessages`, and stores in memory | Implemented and tested |
| `SafetyToolPolicy`: a safety tool optional, recommended or required by the site | Implemented and tested |
| `TableTemplate`, with a ready-made introductory template | Implemented and tested |
| `GameFormat` and `ApplicationMessage`: one-shots, campaigns and the message of an application | Implemented and tested |
| `Discord\ForumAnnouncement` and `Discord\ForumTags`: a post announced in a Discord forum | Implemented and tested |
| A fuzz target on what leaves for Discord | Implemented and tested |
| Posting, searching, first steps and the campaign directory through `phil/matchmaking-bundle`, and the stores in Doctrine DBAL | In `tilttek/looking-for-group-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Posts and weeks](doc/posts-and-weeks.md) | The details of a post, seats, weeks and time zones. |
| [Discord](doc/discord.md) | Announcing a post in a Discord forum channel. |
| [Exceptions](doc/exceptions.md) | What the library throws, and when. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Testing](doc/testing.md) | The package's tests and its fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```php
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\TableSafety\SafetyTool;

$details = new TableDetails(
    PostKind::Table,
    systems: ['srd-5.2'],
    languages: ['fr'],
    seats: Seats::of(3),
    safetyTools: [SafetyTool::XCard],
    availability: Availability::in(new DateTimeZone('America/Toronto'), [WeeklySlot::on(4, '19:00', '23:00')]),
);
$criteria = $details->criteria(); // the criteria of phil/listings a search filters on
```

## Requirements

PHP 8.5 or later, with `ext-mbstring`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
