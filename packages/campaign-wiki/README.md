# tilttek/campaign-wiki

**A campaign's world in one wiki: pages linked by typing their names, game master secrets hidden by block or by page
until revealed, and every page read as one player sees it.**

tilttek/campaign-wiki keeps the pages that describe the world of a campaign — its people, places, factions, items,
lore and events — and reads each of them for one reader at a time, through what that reader knows. What a character
knows comes from `tilttek/player-knowledge`: a secret block of the wiki is one of its secrets.

- **Linked by name.** A block names another page as `[[Duke Orlo]]`, or `[[Duke Orlo|the duke]]` to show another
  text; each page has a title and up to 16 other names, unique in the campaign, compared without regard to case,
  spacing or how an accent was typed. A mention of a name no page holds yet shows to the game master, who may write it.
- **Mentioned in.** Each page lists the pages that mention it, as far as its reader sees them.
- **Secrets by block and by page.** A block, or the whole page, is hidden behind a secret of the campaign: a reader who
  does not know it never sees the block, nor a link to the page; a secret page answers as a page that is not there.
- **As a player sees it.** The game master reads a page with the snapshot of one player to check what it shows them.
- **Where a page appears.** A page notes the sessions, handouts or summaries it appears in, each optionally behind a
  secret, for the journal of the campaign to link back.
- **Exported whole.** Every page a reader sees, as they see it: arrays for JSON, or one Markdown document.
- **Edited safely.** Each change names the version it was made on; a page changed meanwhile is refused, nothing kept.

The facts — a page created, changed, removed, an appearance added or taken back — go to an observer, each once, by
identifiers only.

It is a plain PHP library on `tilttek/player-knowledge`: one service, value objects, ports and a store kept in memory
for tests.

## Status

| Part | State |
|---|---|
| `Page`, `PageKind`, `Block`: pages, their names, their blocks and their secrets | Implemented and tested |
| `Mentions`, `Mention`: `[[Name]]` and `[[Name\|text shown]]` read in one pass | Implemented and tested |
| `Wiki`: create, rename, write, hide, remove, appear, read, index, resolve, mentioned in, appearances, export | Implemented and tested |
| `PageView`, `BlockView`, `Segment`, `PageLink`: a page as one reader sees it | Implemented and tested |
| `Export\MarkdownExport`: one Markdown document of the pages a reader sees | Implemented and tested |
| `Store\InMemoryWikiStore`: the store of the tests | Implemented and tested |
| A Symfony bundle with its Doctrine store, its pages and its editor | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [The wiki](doc/wiki.md) | Pages, names, mentions, secrets, readers, appearances and exports. |
| [Extension points](doc/extension-points.md) | The store, the observer and its events, and who may do what. |
| [Exceptions](doc/exceptions.md) | `CampaignWikiExceptionInterface` and its exceptions. |
| [Testing](doc/testing.md) | The library's tests, its fuzz target and its benchmarks. |
| [Reference](doc/reference.md) | Every type of the library, with its role. |

## Quick start

```php
use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\Wiki;
use Tilttek\PlayerKnowledge\Perspective;

$wiki = new Wiki($store, $knowledge, $observer);

$wiki->create('duke', 'campaign-7', 'Duke Orlo', PageKind::Person, ['The Duke']);
$wiki->write('duke', 1, [
    new Block('b1', 'Rules [[The Inn|the old inn]] from his tower.'),
    new Block('b2', 'Feeds at night.', secret: 'duke-ghoul'),
]);

$page = $wiki->read('duke', $knowledge->snapshot('campaign-7', Perspective::inCharacter('bo')));
// Bo sees the first block only, and a link to the inn if the inn's page is one he may see.
```

## Requirements

PHP 8.5 or later, with the `intl` and `mbstring` extensions, and `tilttek/player-knowledge`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
