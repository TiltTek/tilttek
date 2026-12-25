# tilttek/relationships

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/relationships/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/relationships)

**Links between characters and NPCs and how they evolve.**

tilttek/relationships is a plain PHP library. It keeps the links between the characters and the NPCs of a campaign:
who feels what toward whom, since when, and every change since. It draws the links around one party, or of the whole
campaign, as a graph, and shows each reader only what their character knows, read from tilttek/player-knowledge.

- **One-way or mutual, said explicitly**: a link is felt by one end toward the other, or shared by both; two parties
  hold one mutual link, or one one-way link each way round, so what each feels toward the other is never ambiguous.
- **An attitude that evolves**: a label the campaign chooses — friend, rival, owes a debt — and a standing from -3 to
  +3; each change keeps its date, who wrote it, its session and why; the attitude at any moment is read back.
- **What an NPC feels**: `attitude()` says what one party feels toward another, now or at a moment, for an NPC to
  greet someone the way it should.
- **A graph explorer**: the parties within one to three links of a party, nearest first, and the links between them,
  as they are now or as they were at a moment; the elements of a Cytoscape.js graph, ready to draw.
- **The whole campaign at once**: every link the reader may see, with no party to start from; past the limit, the parties
  with the most links stay.
- **Visible at the most restricted level of its two ends**: a party hidden behind secrets shows to a reader only once
  they know every one; a link shows only when the reader sees both its ends and knows the secrets of the link itself.
  A hidden party never shows, not even as a gap a path goes around.
- **Removed without breaking a page**: removing a party ends every link it has, and returns them; no link is left with
  a missing end.
- **Bounded and checked**: identifiers shared with tilttek/player-knowledge, sixteen secrets per party or link, 500
  changes per link, 2,000 parties per campaign, 200 in the graph around a party; the graphs are fuzzed.
- **Two writers at once lose nothing**: a store refuses a change that does not follow the history it keeps, a link whose
  place was taken or whose end was removed meanwhile, and a party or the secrets of a link saved from a page read before
  another game master changed them; a secret added meanwhile is never erased by a rename.

## Status

| Part | State |
|---|---|
| `Party`, `Attitude`, `Change`, `Relationship`: the parties, the links and their history | Implemented and tested |
| `Relationships`: add, link, change, hide, unlink, remove, the attitude of one party toward another | Implemented and tested |
| `Visibility`: what one reader sees, read from tilttek/player-knowledge | Implemented and tested |
| `Relationships::explore()` and `exploreCampaign()`, `Graph`, `Edge`: the graph around a party or of a campaign, and its Cytoscape.js elements | Implemented and tested |
| `Store\InMemoryRelationshipStore`: the store of the tests | Implemented and tested |
| The bundle, a package of its own: a Doctrine store, the Stimulus controller that draws the graph, the page of a party | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Relationships](doc/relationships.md) | Parties, links, attitudes and their history, visibility and the graph. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/relationships
```

```php
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\Perspective;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;

$relationships = new Relationships(new InMemoryRelationshipStore()); // your own stores in an application
$knowledge = new Knowledge(new InMemoryKnowledgeStore());
$now = new DateTimeImmutable('2026-12-10 20:00 UTC');
$later = new DateTimeImmutable('2026-12-17 21:30 UTC');

$knowledge->record('spy-unmasked', 'campaign-7', 'The stranger is a spy');
$relationships->addParty(Party::character('wren', 'campaign-7', 'Wren'));
$relationships->addParty(Party::npc('spy', 'campaign-7', 'The stranger', secrets: ['spy-unmasked']));

$relationships->link('wren-spy', 'wren', 'spy', Direction::OneWay, new Change(new Attitude('friend', 2), $now, 'member-gm'));
$relationships->change('wren-spy', new Change(new Attitude('betrayed', -3), $later, 'member-gm', 'session-9', 'The letter.'));

$graph = $relationships->explore('wren', $knowledge->snapshot('campaign-7', Perspective::inCharacter('wren')), depth: 2);
$elements = json_encode($graph); // nodes and edges for Cytoscape.js; the spy only once unmasked

$campaign = $relationships->exploreCampaign($knowledge->snapshot('campaign-7', Perspective::inCharacter('wren'))); // every link Wren may see
```

## Requirements

PHP 8.5 or later, and tilttek/player-knowledge.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
