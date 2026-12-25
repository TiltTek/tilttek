# Exceptions

Every exception of the library implements `Exception\RelationshipsExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidRelationship` | An identifier is out of the shape of tilttek/player-knowledge; a name or a note is too long, has a control character, or a name has nothing visible; a label is not a slug of 64 bytes at most; a standing is out of -3 to 3; a party or a link names more than 16 secrets; the version of a party is negative; a link joins a party to itself; a change is dated out of the years 0 to 9999, in UTC, or before the last one, or a link already has 500; a history read back is empty; an exploration follows fewer than 1 link or more than 3, or holds fewer than 1 party or more than 200, 2,000 for a whole campaign; `Visibility` is given parties that are not the ends of the link. Extends `InvalidArgumentException`. | `The standing of an attitude is -3 to 3, not 4.` |
| `Exception\RelationshipConflict` | A party or a link identifier is taken; a party moves to another campaign; a link joins two campaigns; two parties already have their link; a campaign already has 2,000 parties; another writer changed the party, or changed or ended the link, since it was read. Extends `DomainException`. | `The parties "wren" and "ash" already have their relationship, "wren-ash".` |
| `Exception\PartyNotFound` | No party has the identifier, another writer removed it meanwhile, or the reader may not see the root of a graph. Extends `DomainException`. | `No party "spy".` |
| `Exception\RelationshipNotFound` | No link has the identifier. Extends `DomainException`. | `No relationship "wren-ash".` |
