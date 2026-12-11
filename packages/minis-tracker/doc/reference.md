# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Stage` | Unassembled, assembled, primed, painted or based: `step()`, `isPainted()`, `last()`. |
| `Progress` | The models at each stage: `count()`, `painted()`, `percentPainted()`, `percentDone()`, `plus()`, `moved()`. |
| `Miniature` | Models bought together, where each stands, their army and recipes, whether shared: `saved()`, `withProgress()`, `linkedTo()`, `sharedAs()`, `isSeenBy()`. |
| `Photo` | A photo of a miniature at a stage: where the image is kept, and who took it. |
| `StageChange` | Models moved from one stage to another on a day: `reaching()`. |
| `MinisTracker` | The service: `add()`, `miniature()`, `collection()`, `progress()`, `move()`, `link()`, `share()`, `remove()`, `addPhoto()`, `photos()`, `removePhoto()`, `history()`, `reached()`. |
| `Contract\MinisStoreInterface` | Keeps the miniatures, their photos and their history. |
| `Store\InMemoryMinisStore` | The store of the tests. |
| `Exception\MinisExceptionInterface` | Every exception of the library. |
| `Exception\InvalidMiniature` | A value out of its shape or its bounds. |
| `Exception\MinisConflict` | A change the collection cannot take. |
| `Exception\NotAllowed` | A member who may not do this. |
| `Exception\MiniatureNotFound` | No miniature, or none the member may see. |
| `Exception\PhotoNotFound` | No photo, or none the member may see. |
