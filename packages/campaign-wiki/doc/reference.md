# Reference

Every public type of the package, with its role. The types marked internal may change in any version.

## The wiki

| Type | Role |
|---|---|
| `Wiki` | The service: create, get, list, rename, write, hide and remove pages; note and take back appearances; read, index, resolve, mentioned in, appearances and export for a reader. |
| `Page` | A page of a campaign: its title, other names, kind, blocks, secret and version. |
| `PageKind` | Person, place, faction, item, lore, event or other. |
| `Block` | A block of a page: its text, its mentions and its secret. |
| `Mention` | A page named in a text: the name, the text shown, its key and its source. |
| `Mentions` | Reads the mentions of a text, in one pass. |
| `Appearance` | Where a page appears: a kind, a reference and a secret. |

## A page as a reader sees it

| Type | Role |
|---|---|
| `PageView` | A page as one reader sees it, and its arrays for JSON. |
| `BlockView` | A block as one reader sees it: its segments and its plain text. |
| `Segment` | A piece of a block: text, a link to a page, or a name no page holds. |
| `SegmentKind` | Text, link or wanted. |
| `PageLink` | A page in a list: its identifier, title and kind. |
| `Export\MarkdownExport` | Writes pages as one Markdown document. |

## Ports and stores

| Type | Role |
|---|---|
| `Contract\WikiStoreInterface` | Keeps the pages at a version, their names unique, and their appearances. |
| `Contract\WikiObserverInterface` | Told of the events of a campaign's wiki. |
| `Store\InMemoryWikiStore` | The pages and appearances in memory, for tests. |

## Events

| Type | Role |
|---|---|
| `Event\WikiEventInterface` | Every event. |
| `Event\PageCreated` | A page was created. |
| `Event\PageChanged` | The names, the kind, the blocks or the secret of a page changed. |
| `Event\PageRemoved` | A page was erased, with its appearances. |
| `Event\AppearanceAdded` | A page was noted as appearing somewhere. |
| `Event\AppearanceRemoved` | An appearance of a page was taken back. |

## Exceptions

| Type | Role |
|---|---|
| `Exception\CampaignWikiExceptionInterface` | Every exception of the library. |
| `Exception\InvalidWiki` | A value out of its shape or its bounds. |
| `Exception\WikiRefused` | A call well formed but not allowed. |
| `Exception\PageNotFound` | No page has the identifier, or its reader may not know it. |
| `Exception\WikiConflict` | What is kept changed since it was read. |

## Internal

| Type | Role |
|---|---|
| `Internal\Identifier` | The shape of an identifier. Internal. |
| `Internal\Text` | The shapes of a name and of the text of a block. Internal. |
| `Internal\Name` | The key a name is compared by. Internal. |
