# The journal

A journal holds entries; each entry belongs to one journal, by its identifier. For a campaign, the journal's
identifier is the campaign of its knowledge in `tilttek/player-knowledge`, so that the secrets of its blocks are the
campaign's.

## Genres

| Genre | Tells | Subject |
|---|---|---|
| `Genre::Session` | The summary of a session, written by the game master or a player, or assembled from what happened. | The session, optional. |
| `Genre::Character` | The journal of one character, written by its player. | The character, required. |
| `Genre::Solo` | The journal of a game played alone, its rolls and oracle answers set among the text. | Optional. |
| `Genre::Play` | What a player remembers of a game recorded in a log of games played, board games included. | The recorded play, required. |

A play entry names the play it remembers and holds only what the player writes of it: the players, the scores and the
winner stay in the log of games played, which the application reads beside the entry.

## Entries

`Journal::draft()` drafts an entry without blocks: its identifier, journal, genre, author, title of 1 to 150
characters, subject and audience. A journal holds 10 000 entries at most.

- `retitle()` changes the title, the audience or the subject;
- `write()` writes the blocks, up to 200, in place of those the entry held; a published entry stays published;
- `accept()` takes a proposed block as the writer's own;
- `publish()` publishes the entry at the time given; an entry published already keeps its first time;
- `withdraw()` takes a published entry back to a draft;
- `remove()` erases it.

Each change names the version it was made on: an entry changed meanwhile is refused with `JournalConflict`, nothing
kept, and the change is made again on the entry read anew. A change that changes nothing keeps and tells nothing.

`entry()` and `entries()` give the entries as they are kept, drafts and every block included: what an editor works on.
They are for who may edit, never for a reader.

## Blocks

A `Block` holds a text of 1 to 20 000 characters of UTF-8 — the Markdown or the plain text its author wrote, which the
library reads only for its mentions — and:

- its kind, for the rendering: `BlockKind::Text`, `Roll` (a roll and its result, as the application wrote them down),
  `Oracle` (a question and its answer), `Prompt` (a writing prompt) or `Event` (something that happened in a session);
- its audience and its secret, below;
- its origin: `BlockOrigin::Written` by the writer, `Assembled` from an event of the session, or `Proposed` to the
  writer;
- its source: what it was assembled from, or nothing.

The rolls and the oracle answers are written down as text: the library rolls nothing and asks no oracle. An
application that rolls with `tilttek/dice` writes the expression and the result in a roll block.

## Who reads what

An entry and each of its blocks have an audience:

| Audience | Read by |
|---|---|
| `Audience::Everyone` | Every reader of the journal. |
| `Audience::GameMaster` | The game master — a reader whose snapshot knows everything — and the author. |
| `Audience::Author` | The author alone: the game master does not read it either. |

A block may also hide behind a secret of the campaign: a reader sees it once the secret is revealed to them, as
`tilttek/player-knowledge` records it, and the game master always does. A block is seen when its reader is in its
audience and knows its secret.

A draft is read by its author and the game master only; a published entry by its audience. An entry a reader may not
read answers as an entry that is not there.

## Drafts from the session

`Journal::assemble()` drafts the summary of a session from the events the application's
`Contract\SessionEventSourceInterface` gives: a roll, a card drawn, a quest taken, loot found, a note, each a
`SessionEvent` with its reference, its line of text, its time, its kind, its audience, its secret and its author.

- The events are sorted by the time they happened; events of the same time keep the order given.
- An event whose secret the writer does not know is left out: a player writing the summary never reads in their draft
  what they never learned.
- An event outside the writer's audience is left out, its audience read for the event's own author: an event for the
  game master reaches the game master and its author, an event for its author reaches its author alone, and an event
  without an author for either is assembled by the game master alone, or by no one. A block assembled is read as the
  writer's, so an event kept from the writer would otherwise reach them.
- Each event becomes a block assembled from it, `event-1`, `event-2`…, its source the event's reference.
- A session gives 200 events at most, one block each.
- The draft is a session entry of the writer, its subject the session. Nothing is published: the writer rewrites the
  draft, adds to it, takes out what does not belong, then publishes it.

## Proposals and reviews

A block proposed to the writer — a summary drafted by an assistant from the session, a text another player offered —
is written with `BlockOrigin::Proposed`. An entry holding a proposed block is not published, and a published entry
takes none: the writer accepts the block with `accept()`, which keeps its text as the writer's own, or rewrites it.
An assembled block needs no acceptance: the writer who publishes the entry publishes it.

## Taking turns

`WriterRotation::next()` names who writes the summary of the next session: the first member of the roster who never
wrote one, else the member whose last summary is the oldest. Its roster holds 1 to 1 000 people; people who wrote but
left the roster are passed. An application rewards the writer when it is told `EntryPublished` for a session entry,
which carries the author.

## Reading

A `Reader` is a person and a `KnowledgeSnapshot`; the journal it reads is the campaign of the snapshot, and a snapshot
that knows everything is the game master's.

- `read()` gives one entry as the reader sees it: an `EntryView` holding the blocks the reader sees, in their order;
- `timeline()` gives every entry of the reader's journal the reader sees, in the order they were drafted, of one genre
  or one subject if asked: the sessions told, the journal of one character.

Each `BlockView` holds its text cut into `Segment`s: plain text, or a link to a page. A mention `[[Name]]` or
`[[Name|text shown]]` is a link when the application's `Contract\PageDirectoryInterface` says the name leads to a page
the reader sees, plain text showing its text otherwise. The directory is asked once a call, for the names of the blocks
the reader sees: a name in a block kept from the reader is never asked.

A mention is read in one pass without backtracking: a name of 1 to 150 characters without brackets, "|" or line
breaks; anything else between brackets stays text. A block holds 200 mentions at most. `Block::mentionNames()` gives
the names a block mentions, each once: what an application notes as the pages an entry tells of, such as the
appearances of a page of `tilttek/campaign-wiki`, behind the block's secret.

## Exports

`EntryView::toArray()` gives plain arrays for a JSON export, the time of publication in RFC 3339.
`Export\MarkdownExport` writes entries as one Markdown document: each entry an anchor and a heading, the day it was
published, its blocks in their order — a roll, an oracle answer or a prompt as a quotation — and each link to a page
where the application keeps it, given as a pattern such as `%s.md` or `https://example.org/wiki/%s`. The text of a
block is written as its author wrote it; the title and the text of each link are escaped.

What a reader exports is what `timeline()` gives them: nothing they may not read.
