# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Date the world in its own calendar | Pass the `Calendar` of `tilttek/fantasy-calendar` the application defines. |
| Store a timeline | Keep the form `TimelineCodec::toArray()` writes, and read it back with `fromArray()`. |
| Name the audiences | Choose the keys — factions, guilds, characters — and give each player theirs in `Viewer::player()`. |
| Tie entries to plots and characters | Choose the kinds and identifiers of `Link`. |
| Reveal on time | Run a task at `TimelineReader::nextReveal()` and tell the players what `revealedSince()` gives. |
| Draw the frieze | Read the rows and the flags of `Layout::of()`. |
