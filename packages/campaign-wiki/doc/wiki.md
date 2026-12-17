# The wiki

`Wiki` keeps the pages of a campaign's world and reads them for one reader at a time.

## Pages

A `Page` belongs to one campaign and holds:

- an identifier, opaque and stable: 1 to 128 letters, digits, `_`, `.`, `:` or `-`, starting with a letter;
- a title of 1 to 150 characters, without control characters or surrounding spaces, and up to 16 other names of the
  same shape;
- what it describes, a `PageKind`: person, place, faction, item, lore, event or other;
- up to 200 blocks, in their order;
- the secret that hides the whole page, or none;
- its version, raised by one at each save.

A campaign holds up to 10 000 pages.

`Wiki::create()` makes a page without blocks; `rename()` changes its title, its other names or its kind; `write()`
replaces its blocks with those given; `hide()` puts the page behind a secret, or shows it to every reader with null;
`remove()` erases it with its appearances. `page()` and `pages()` give the pages as they are kept, secret blocks
included: they are for the game master's editor.

Each change but `create()` names the version it was made on. A page saved meanwhile raises `WikiConflict`, nothing
kept: the editor reads the page again, and the author makes the change again on it. A change that changes nothing —
the same names, the same blocks, the same secret — keeps nothing and tells nothing.

## Names

The names of a page are unique in its campaign, so that each mention leads to one page. Names are compared by a key:
the name in Unicode compatibility form (NFKC), case-folded, its runs of spaces made one. "Duke  Orlo", "duke orlo" and
"DUKE ORLO" are the same name; so are "Café" typed with a composed or a combining accent. A name another page holds
raises `WikiRefused`, whose message says only that the name is unavailable — neither the page, which may be a secret
one, nor that a page holds it —, and the store's `WikiConflict` says the same; a name the page held already, moved from
an alias to its title, is allowed. A name stays unique in the whole campaign, secret pages included: a reader who does
not see the page learns that the name is taken, not by what.

`Wiki::resolve()` gives the page a name leads to, as a `PageLink`, when the reader sees it, and null otherwise —
whether no page holds the name or the reader may not know the page.

## Blocks and mentions

A `Block` holds an identifier, unique in its page, a text of 1 to 20 000 characters of UTF-8 — no control characters
but the tab and the line breaks — and the secret that hides it, or none. The library does not render the text: it holds
what the author wrote, Markdown or plain text, and reads it only for its mentions.

A mention is written `[[Name]]`, or `[[Name|text shown]]`. The name is 1 to 150 characters without brackets, `|` or
line breaks, and the text shown 1 to 150 characters without brackets or line breaks; the spaces around both are
dropped, and an empty text shown falls back to the name. What is not a mention stays text: `[[ ]]`, `[[a name too long
…]]`, a single bracket. A block holds up to 200 mentions.

`Mentions::split()` cuts a text into its plain pieces and its `Mention`s; joined back with each mention's source, they
give the text. The reading is one pass, without backtracking: its cost grows with the length of the text, whatever it
holds.

## Readers

Every call that reads the wiki for a reader takes a `KnowledgeSnapshot` of `tilttek/player-knowledge`: the game
master's, who knows every secret; a character's; a player's at the table. What a reader sees:

- a page without a secret, or whose secret the reader knows; any other answers `PageNotFound`, as a page that is not
  there, so that a player cannot learn a secret page exists by asking for it;
- the blocks without a secret, or whose secret the reader knows, in their order;
- for each mention, a `Segment`: a link to the page it names when the reader sees that page; for the game master, a
  name no page holds yet; plain text otherwise. A player reads a mention of a secret page and a mention of a name no
  page holds alike, as plain text.

A snapshot reads one campaign: a page of another campaign answers `PageNotFound`, and the lists are empty.

| Call | Gives |
|---|---|
| `read()` | The `PageView` of one page: its names, its kind, and its `BlockView`s, each a list of segments. |
| `index()` | The `PageLink`s of every page the reader sees, in the order they were created. |
| `mentionedIn()` | The `PageLink`s of the pages that mention the page in a block the reader sees, the page itself left out. |
| `appearances()` | Where the page appears, as far as the reader sees. |
| `export()` | The `PageView` of every page the reader sees. |

A `PageView` holds nothing its reader may not see: a template given it shows it all. To check what a page shows a
player, the game master reads it with that player's snapshot.

A secret removed from the campaign's knowledge is known by nobody but the game master: the blocks and pages behind it
show to the game master only, until the editor writes them again without it.

## Appearances

An `Appearance` says where a page appears outside the wiki: what holds it — `session`, `handout`, `summary` — its
reference there, and the secret a reader must know to see it, or none. `Wiki::appear()` notes it once by kind and
reference, and `disappear()` takes it back; a page holds up to 1 000 appearances. The journal of the campaign notes the
pages a summary mentions, and each page then lists the sessions it appeared in.

## Exports

`Wiki::export()` gives every page the reader sees, as the reader sees it: the whole wiki for the game master, what a
player may take home for a player. `PageView::toArray()` turns a page into arrays, for a JSON export.

`Export\MarkdownExport::document()` writes pages as one Markdown document: each page an HTML anchor `page-<id>` and a
second-level heading, its other names in italics, then its blocks, each link to another page an internal link to its
anchor, each name no page holds in italics. The text of a block is written as its author wrote it; the titles, the
other names and the text of each link are escaped. A Markdown renderer shows the document with its raw HTML disabled
but for the anchors.

## Secrets

A block, a page or an appearance is hidden behind a secret of `tilttek/player-knowledge`. The wiki asks
`Knowledge::secret()` whether the secret exists and belongs to the page's campaign before it keeps it, and raises
`WikiRefused` otherwise. The application records the secret — with an origin of kind `wiki-block` and the block as its
reference, say — then writes the block behind it, and reveals it through `Knowledge::reveal()`: the next snapshot of
the reader shows the block.
