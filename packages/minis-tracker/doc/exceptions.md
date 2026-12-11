# Exceptions

Every exception of the library implements `Exception\MinisExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidMiniature` | An identifier is out of the shape of tilttek/player-knowledge; a name, a source, a location or a credit is too long, blank or has a control character; the models, the recipes or a revision are out of their range; the recipes name one twice; a key of a `Progress` is not a stage, or a count is negative; the models at each stage do not add up to the miniature; no model moves, or they stay at their stage; a miniature is added not new; a collection holds 10,000 miniatures, or a miniature 50 photos. Extends `InvalidArgumentException`. | `A miniature has 50 photos at most.` |
| `Exception\MinisConflict` | An identifier is taken; fewer models stand at a stage than the ones moved; a miniature was saved by another writer first. Extends `DomainException`. | `Only 3 models stand at the stage "unassembled".` |
| `Exception\NotAllowed` | A member changes a shared miniature that is not theirs, or reads the history of another. Extends `DomainException`. | `Only the owner changes a miniature.` |
| `Exception\MiniatureNotFound` | No miniature has the identifier, or the member may not see it. Extends `DomainException`. | `No miniature "box-1".` |
| `Exception\PhotoNotFound` | No photo has the identifier, or the member may not see its miniature. Extends `DomainException`. | `No photo "photo-1".` |
