# Sounds

Every sound the library handles points to its audio by a source: the application's reference to the file, a path
or an identifier, 1 to 255 characters on one line. The library never opens it.

## The board

An `Effect` is a short sound played on demand. Its key, 1 to 64 lowercase letters, digits and inner hyphens, names
it on the board; its name, 1 to 80 characters, is what the table sees. Its duration and size are the ones the
application measured when the file was uploaded. It has a `Volume`, an optional emoji of one visible character, and
may be hidden: `nameShownTo(false)` then gives `null`, so that the players hear the sound without being told what is
coming.

A `Board` holds up to 100 effects, each checked against its `EffectLimits`: 5 200 milliseconds and 524 288 bytes by
default, Discord's bounds. Its `PlayPolicy` names the game master, who may always play, then lets every player in or
only the ones named. `play()` checks the player before the key, so that a player the board does not let in learns
nothing of its sounds. Every change, `with()`, `without()` or `withPolicy()`, gives a new board.

## The ambiences

An `Ambience` is a loop, with its own volume, and up to 20 `Layer`s. A layer waits a gap drawn between its minimum
and its maximum, 1 to 3 600 seconds, plays, then waits again.

`AmbienceScheduler::plan()` gives the `Cue`s of a stretch of the scene, from its first second, included, to its last,
excluded, up to a day: each cue is a layer and the second it starts, sorted by second then by the order of the
layers. The scheduler takes a `Random\Randomizer`: a seeded engine replays the same scene, for a test or for a
recording. The application plans a stretch ahead and plans again before it runs out.

## The playlists

A `Playlist` holds up to 200 `Track`s, each with a volume, a fade in and a fade out of 0 to 30 000 milliseconds, and
a name that may be hidden as an effect's. Its `PlaybackMode` decides what `pass()` gives, one pass of the playlist as
the tracks that start together:

| Mode | A pass |
|---|---|
| `Sequential` | Each track on its own, in the order given. |
| `Shuffle` | Each track on its own, in an order drawn by the randomizer given. |
| `Simultaneous` | Every track at once. |
| `OnDemand` | Nothing: the game master starts each track. |

## The volumes

A `Volume` is a whole percent, 0 to 100: never above the recording. `through()` hears one volume through another,
rounded down: 50 % through 50 % is 25 %.

A `Mixer` is one listener's choice: a master and a volume per `Channel`, music, ambience and effects. `level()`
gives what they hear of a sound played at a volume on a channel: the sound through the channel, then through the
master. Each player keeps their own mixer; the game master's choices never change it.
