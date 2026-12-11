# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the collections | Implement `Contract\MinisStoreInterface`; the service checks every rule before it writes, `saveMiniature()` refuses a miniature that does not follow the revision kept, and `removeMiniature()` forgets its photos and its history too. |
| Store the photos | Keep the image in the application's storage, and pass its key or address as `Photo::$location`. |
| Show an army or a recipe | Read `Miniature::$army` from tilttek/wargame-army and `Miniature::$recipes` from tilttek/paint-recipes. |
| Show the month's progress | Pass `reached()` the first instant of the month and the first of the next. |
