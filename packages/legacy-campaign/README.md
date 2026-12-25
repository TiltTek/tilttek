# tilttek/legacy-campaign

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/legacy-campaign/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/legacy-campaign)

**Legacy campaigns and their permanent changes.**

tilttek/legacy-campaign is a plain PHP library. It keeps what a legacy campaign changes for good: the elements the
table unlocks, destroys and marks, the sealed envelopes that open when the story earns them, and the journal of every
permanent change, which nothing undoes.

- **Elements in their box or in play**: a city, a class, a rule, an item; each starts locked or unlocked, and a
  destroyed element never comes back.
- **Stickers that never come off**: a scar, a fortification, a curse, put on an element in play and kept even once it
  is destroyed.
- **Sealed envelopes**: what the players read on the outside, a condition — "when the city falls", "when the vault is
  found and the king is scarred" —, and what it holds: a text and the elements it unlocks. An envelope opens at the
  first change after which its condition is met, and each opening may open another; a manual one waits for the game
  master.
- **A calendar of weeks**: the table starts one week at a time, and an envelope can wait for a given week — "in week
  12", or "in week 12, once the vault is found", with the other conditions.
- **A journal that is never rewritten**: each change numbered and dated, with who wrote it, its session, its note and
  the change it follows from; a mistake is answered by another change, never by an erasure, and a forgotten step is
  caught up with the session it was due in.
- **A sheet read at a glance**: what is unlocked, what is destroyed, what each element carries, which envelopes are
  open; the players see only what the table has seen, and the outside of the envelopes still sealed.
- **An export that comes back**: the sheet and the journal of one perspective, ready for `json_encode()`; the one of the
  game master is a whole copy, replayed under the rules of the game before it is restored.
- **Bounded and checked**: 1,000 elements, 200 envelopes and 10,000 changes per campaign, 32 stickers per element;
  conditions three combinations deep; fuzzed.

## Status

| Part | State |
|---|---|
| `Element`, `Sticker`, `Occasion`, `Condition`, `Envelope`, `PermanentChange`: the values | Written and tested |
| `LegacyCampaign`: add, unlock, destroy, mark, open, start a week, and the envelopes that follow | Written and tested |
| `CampaignState`: the campaign replayed from its journal | Written and tested |
| `Sheet`, `SheetElement`, `EnvelopeView`, `export()`: the campaign as one perspective sees it | Written and tested |
| `CampaignExport`, `restore()`: a campaign brought back from its export | Written and tested |
| `Store\InMemoryLegacyCampaignStore`: the store of the tests | Written and tested |
| The bundle, a package of its own: a Doctrine store, the sheet page, the opening of an envelope on screen | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Legacy campaigns](doc/legacy-campaign.md) | Elements, stickers, envelopes and their conditions, the calendar, the journal, the sheet, the export and its return. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz targets. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/legacy-campaign
```

```php
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\Perspective;

$campaign = new LegacyCampaign($store);

$campaign->addElement(new Element('port-alder', 'campaign-7', 'city', 'Port Alder', unlockedFromStart: true));
$campaign->addElement(new Element('old-tomb', 'campaign-7', 'place', 'The old tomb'));
$campaign->addEnvelope(new Envelope('fall', 'campaign-7', 'Open when the city falls', Condition::destroyed('port-alder'), 'Ash covers the bay.', ['old-tomb']));

$changes = $campaign->destroy('port-alder', new Occasion($now, 'member-gm', 'session-9', 'The siege.'));
// the city destroyed, the envelope opened, the tomb unlocked: three lines of the journal

$sheet = $campaign->sheet('campaign-7', Perspective::Players);
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
