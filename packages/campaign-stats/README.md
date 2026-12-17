# tilttek/campaign-stats

**Campaign statistics.**

tilttek/campaign-stats is a plain PHP library. It tells the story of a campaign in numbers — the sessions held and
cancelled, the hours played, who came and how often, the levels and the steps of the story, the memorable moments the
game master noted, the dice of the table — computed each time they are asked from what the campaign already records.
It stores nothing of its own: a source reads the play log, the scheduler, the progression and the dice where they are
kept.

- **Read, never stored twice**: one port, `CampaignSource`, yields the sessions, the milestones and the rolls of a
  campaign over a period; an adapter reads them where the application already keeps them.
- **Sessions and hours**: the sessions held and cancelled, the minutes played, the average length of the sessions
  whose length is known, the first and the last; a session the source reports twice counts once; an unknown length
  stays unknown rather than guessed.
- **Attendance**: for each player who came, the sessions attended out of the sessions held, the most faithful first.
- **Milestones and the recap**: levels reached, steps of the story and the game master's memorable moments, in the
  order they were reached, to build the campaign's recap from.
- **The table's dice, added up**: the rolls by kind of die, their average beside a fair die's, how often each came up
  at its highest and its lowest face.
- **Kind to the players**: a player's luck with the dice is shown to that player alone, never to the table, and
  the table's dice hide a die one player mostly rolled; no figure ranks the characters' deaths.
- **Bounded and checked**: at most 10 000 items read from each source for one result, which says when there were
  more; bounded input; fuzzed.
- **Worker-safe**: immutable values, a stateless service.

## Status

| Part | State |
|---|---|
| `Session`, `Milestone`, `Roll`, `Period`: what a campaign records, bounded and checked | Implemented and tested |
| `CampaignStatistics`, `CampaignSummary`, `Attendance`: the summary of a campaign, computed when asked | Implemented and tested, fuzzed |
| `DiceSummary`, `DieTally`: the dice of the table, and a player's own luck | Implemented and tested |
| `Contract\CampaignSource`, `Store\InMemoryCampaignSource`: the port and the source of the tests | Implemented and tested |
| The adapters of the play log, the scheduler and the progression, and the bundle's pages | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Statistics](doc/statistics.md) | What a summary holds, how it reads the campaign, the dice and the players' luck. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/campaign-stats
```

```php
use Tilttek\CampaignStats\CampaignStatistics;
use Tilttek\CampaignStats\MilestoneKind;

// $source implements Contract\CampaignSource over the play log, the scheduler and the progression.
$statistics = new CampaignStatistics($source);
$summary = $statistics->summary('campaign-12');

echo $summary->held, ' sessions, ', intdiv($summary->minutes, 60), " hours\n";

foreach ($summary->attendance as $attendance) {
    echo $attendance->player, ': ', $attendance->attended, ' of ', $attendance->held, "\n";
}

foreach ($summary->milestonesOf(MilestoneKind::Highlight) as $moment) {
    echo $moment->on->format('Y-m-d'), ' ', $moment->label, "\n";
}

$myLuck = $statistics->luckOf('campaign-12', viewer: $member, player: $member);
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
