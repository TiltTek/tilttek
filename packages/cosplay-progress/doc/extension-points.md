# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the projects and the stashes | Keep the forms `ProgressCodec` writes, and read them back with it. |
| Keep the photos | Store the files in the application, and give each `Photo` the identifier or the address of its upload. |
| Say who is a friend | Pass `friend: true` to `Project::isVisibleTo()` when the application says the viewer is a friend of the owner. |
| Read the convention from phil/convention-bundle | Build a `Target` from the event: its identifier, its name, the instant it opens. |
| Register the costume in a contest | Register an entry with tilttek/cosplay-contest, then give its identifier to `withContestEntry()`. |
| Show the craftsmanship to a jury | Pass `Project::buildPhotos()` to the screens of the jury. |
