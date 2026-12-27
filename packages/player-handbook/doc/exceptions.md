# Exceptions

Every exception of the library implements `Exception\PlayerHandbookExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidHandbook` | An identifier is out of the shape of tilttek/player-knowledge; a title, a body, a source, a licence or a note is too long, blank, or has a control or bidirectional character; an audience names no player or more than 100; an edition has no section or more than 200, two with the same key, or a number past 10,000; an edition is dated before the one in force. Extends `InvalidArgumentException`. | `The sections of an edition is between 1 and 200.` |
| `Exception\HandbookConflict` | An edition is the same as the one in force; another edition was published since the one read. Extends `DomainException`. | `Nothing changed since edition 3.` |
| `Exception\HandbookNotFound` | The campaign has published no handbook, no edition has the number, or the player reads no section with the key, hidden or missing alike. Extends `DomainException`. | `The handbook of the campaign "campaign-1" has no edition 4.` |
