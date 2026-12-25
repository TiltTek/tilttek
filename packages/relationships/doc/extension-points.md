# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the parties and links | Implement `Contract\RelationshipStoreInterface`; the service checks every rule before it writes, and the store refuses again what another writer changed since. |
| Name the attitudes | Choose your labels, and translate each by its slug in the application. |
| Hide a party or a link | Record a secret in tilttek/player-knowledge, and name it in the party's or the link's secrets. |
| Choose who reads a page | Pass the `KnowledgeSnapshot` of the perspective the page shows: game master, character, player at the table. |
| Draw the graph | Pass `Graph::elements()`, or its JSON, to Cytoscape.js or another library, from a Stimulus controller. |
| Give an NPC its manners | Read `Relationships::attitude()` before a scene. |
| Tidy after a removal | Read the links `removeParty()` returns. |

## Writing a store

A store reads a link back with `Relationship::fromHistory()`. Some of its writes hold a promise two writers at once
would break; make each of them one transaction:

- `addRelationship()` refuses a link that another one excludes, as `Relationship::excludes()` says. In a database, keep
  one row for each way a link is felt, one for a one-way link and two for a mutual one, unique by its two parties in
  order.
- `addRelationship()` refuses a link whose end is gone, or is now a party of another campaign: a foreign key to the
  identifier and the campaign of the parties holds it.
- `addParty()` keeps the party at version 1, and `saveParty()` at the version after the one given. `saveParty()` refuses
  a party its campaign does not hold, and one kept at another version: name the identifier, the campaign and the version
  in the update, and when it changes no row, read the party to tell which of the two it is.
- `saveRelationship()` refuses a link that is not the one kept with exactly one more change: lock the link, read it, and
  ask `Relationship::follows()`. A unique key on the link and the number of the change is not enough: the link may have
  ended, and a new one taken its identifier.
- `saveSecrets()` replaces the secrets of the link kept, not those of the link given: lock the link, read it, ask
  `Relationship::isSameLinkAs()`, and leave its history alone, a change written since the page was read included.
- `deleteParty()` erases the party and its links, all or none, and returns those links: lock the party, then its
  links, before you read them, or a link begun or changed meanwhile is erased and not returned as it was.
- `deleteRelationship()` returns the link as it was erased, null when there is none: lock the link before you read it.

Compare identifiers byte for byte: `Wren` and `wren` are two parties. Keep the dates to the microsecond, or two changes
of the same second may read as one moment. Keep the secrets of a link in their order: `Relationship::follows()`
and `isSameLinkAs()` compare them as a list, and refuse every write of a link whose secrets come back in another one.

In the monorepo, `tests/Unit/Store/RelationshipStoreContractTestCase.php` holds these promises as tests, whatever the
store: extend it, and give it an empty one.
