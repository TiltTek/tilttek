# Relationships

## Parties

A `Party` is one end of a link: a character of a player (`Party::character()`) or of the game master
(`Party::npc()`), in one campaign, with a name. Its secrets are the identifiers of secrets of tilttek/player-knowledge
a reader must all know to see the party at all: the spy nobody has unmasked yet is a party with the secret
`spy-unmasked`.

`Relationships::addParty()` keeps a new party, up to 2,000 in a campaign; `updateParty()` renames it or changes its
secrets, within its campaign, and replaces it whole. A party is kept at a `version`, 1 at first and one more at each
save. `updateParty()` refuses a party read at another version than the one kept, with a `RelationshipConflict`, so that
a rename never erases a secret another game master added meanwhile. A page that edits a party sends its version back:

```php
$ash = $relationships->party('ash'); // the page shows the name, and keeps $ash->version in a hidden field

// when the form comes back, with the version the page was read at
$relationships->updateParty($relationships->party('ash')->with(name: 'Ash the smith', version: $versionOfThePage));
```

Do not give the identifier of a removed party to a new one: a page still open on the first would save over the second,
whose version starts again at 1.

`removeParty()` erases a party with every link it has, and returns those links, so that the application can tidy what
pointed to them and no link is left with a missing end.

## Links

`Relationships::link()` begins a link between two parties of one campaign, with its first `Change`. Its `Direction`
says how it is felt:

- `Direction::OneWay`: what the first end feels toward the second. The second may feel otherwise, in a one-way link of
  its own: Wren trusts Ash, Ash distrusts Wren.
- `Direction::Mutual`: felt the same by both ends: siblings, sworn allies, a shared debt.

Two parties hold either one mutual link, or one one-way link each way round; any other link between them is refused.
A link may name secrets of its own, beyond those of its ends: Bo hates the Duke, which nobody knows yet.

`Relationships::replaceSecrets($id, $secrets, $read)` gives a link other secrets, and keeps its history: it hides a link
everyone knew, shows one again with an empty list, or forgets a secret erased from tilttek/player-knowledge. `$read` is
the secrets the link had on the page that edits them, in any order: when another game master changed them since, a
`RelationshipConflict` is thrown and nothing is kept. An attitude written meanwhile is no conflict, and stays.

## Attitudes and their history

An `Attitude` is a label the campaign chooses — a slug such as `friend`, `rival` or `owes-a-debt`, translated by the
application — and a standing from -3, hostile, to +3, devoted. `isFriendly()` and `isHostile()` read the sign.

Each `Change` keeps the attitude taken, when, the member who wrote it down, the session it happened in when it
happened in play, and a note. `Relationships::change()` adds one to the history of a link, at or after the last one;
`Relationship::history` keeps them all, oldest first, up to 500. `attitude()` is the current one, `attitudeAt()` the
one at a moment, `since()` when the link began and `changedAt()` when it last changed.

A link has no clock: a change dated in the future by mistake refuses every change dated before it. Refuse such a date in
the application. When another writer changed or ended the link since it was read, `change()` throws a
`RelationshipConflict` and keeps nothing: call it again, on the link as it now is.

The history keeps the identifier of the member who wrote each change, and its note, until the link is erased. Give
`Change` an identifier that says nothing by itself, so that the application can erase the person behind it, and keep
personal details out of the notes.

`Relationships::attitude($from, $to)` says what one party feels toward another — from a one-way link from the one to
the other, or a mutual link between them — now or at a moment: what an NPC reads before it greets someone. It reads
as the game master: it is meant for the game, not for a page.

`Relationships::unlink()` ends a link, erases its history and returns the link as it was erased; to keep the memory of a
broken friendship, change its attitude instead.

## Visibility

A link is visible at the most restricted level of its two ends. `Visibility` takes the `KnowledgeSnapshot` of one
reader, from tilttek/player-knowledge, and:

- `sees($party)`: the party is of the snapshot's campaign, and the reader knows every one of its secrets;
- `seesRelationship($relationship, $from, $to)`: the reader knows every secret of both ends and of the link itself;
- `Visibility::secretsOf()`: those secrets, each once.

The game master's snapshot knows every secret, and sees everything. A player's snapshot at the table may know more
than their character's: the application chooses the perspective of the page.

Only `explore()`, `exploreCampaign()` and `Visibility` check the reader. Every other method of `Relationships` is for the
game master and the game: `party()`, `relationship()`, `relationshipsOf()` and `attitude()` read what is hidden, and the
message of a refused `addParty()` or `link()` names a party or a link that is. Check who calls them in the application.

## The graph explorer

`Relationships::explore($root, $snapshot, $depth, $at, $maxParties)` gives the `Graph` around a party, as the reader
of the snapshot may see it:

- the root, then the parties reached one link away, then two, up to `$depth`, from 1 to 3;
- a party is reached only when the reader sees it, and through a link the reader sees, so that a hidden party never
  shows, not even as a gap a path goes around;
- the links between two parties already reached are drawn, those at the last distance included;
- given a moment, the links show with the attitude they had then, and those begun later are left out;
- at most `$maxParties` parties, 100 by default and 200 at most; `truncated` says whether some were left out.

A root that does not exist, or that the reader may not see, throws the same `PartyNotFound`, which tells nothing of a
hidden party.

### The whole campaign

`Relationships::exploreCampaign($snapshot, $at, $maxParties)` gives the `Graph` of every link of the snapshot's campaign,
with no party to start from:

- the same parties and links are hidden as in `explore()`: a link shows only when the reader sees both its ends and
  knows its own secrets;
- a party no visible link touches is left out, whether it has no link or only hidden ones: the graph does not tell
  which;
- given a moment, the links show with the attitude they had then, and those begun later are left out;
- at most `$maxParties` parties, 200 by default and 2,000, a whole campaign, at most. Past the limit, the parties with
  the most links the reader sees are kept, with the links between them, and `truncated` is true. A party kept may then
  have no link left in the graph.

The parties come in the order they were first kept. `root` is null, `distance()` gives null for every party, and the
nodes of `elements()` have no `distance`. Whatever the limit, every link of the campaign is read, with its history.

### Reading and drawing a graph

`Graph::parties`, `edges`, `has()` and `distance()` read the graph; `elements()`, and `json_encode()`, give the elements
of a Cytoscape.js graph. Each `Edge` carries its whole `Relationship`: the notes, the secrets and the changes made after
the moment shown. The elements leave them out; a page for players shows no more than they do.

```json
{
    "nodes": [{"data": {"id": "party:wren", "label": "Wren", "kind": "character", "distance": 0}}],
    "edges": [{"data": {"id": "relationship:wren-ash", "source": "party:wren", "target": "party:ash", "label": "rival", "standing": -2, "mutual": false}}]
}
```

The identifiers are prefixed, because Cytoscape.js keeps nodes and edges in one namespace. A Stimulus controller of the
application draws them. Write the standing beside the colour of an edge, and list the links next to the drawing: a
colour alone, or a drawing alone, leaves readers out.
