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

A file played again when it ends leaves a short gap: a browser takes a moment to start over, and an encoder adds
silence at both ends. A `LoopSpan` tells the part that repeats, in milliseconds, so that a player that schedules its
sounds, with the Web Audio API for example, starts turn `n` at `n` times its `period`:

```php
new Ambience('Forest', 'loops/forest.ogg', span: new LoopSpan(25, 48_025)); // a turn every 48 000 ms
new Ambience('Rain', 'loops/rain.ogg', span: new LoopSpan(0, 60_000, new Crossfade(800))); // every 59 200 ms
```

A recording made to loop needs only its two ends. For another one, the crossfade covers the seam: each turn starts
`overlap` milliseconds before the one before it ends.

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

A `Crossfade` of up to 30 000 milliseconds chains each step of a playlist with the next, in place of the fades of their
tracks. `overlap()` gives how long two tracks are heard together, half of the shorter one at most, and `in()` and
`out()` their gains at a share of that time, whose power stays even:

```php
$level = new Loudness(Loudness::BROADCAST); // -23 LUFS
$tavern = new Track('Tavern', 'music/tavern.ogg', loudness: new Loudness(-17.0));
$travel = new Playlist('Travel', PlaybackMode::Sequential, [$tavern, $road], new Crossfade(4_000), $level);

$travel->crossfade->overlap(180_000, 200_000); // 4000: the next track starts 4 seconds before the end
$travel->volumeOf($tavern)->percent;           // 50: 6 LU above the level
```

The application measures the `Loudness` of each recording, -70 to 0 LUFS, when it is uploaded. A track louder than the
level of its playlist is brought down to it; a quieter one, or one nobody measured, plays at its own volume, since a
volume never goes above the recording: choose a level near the quietest track.

The library plays nothing: these values are for the player. The one of `tilttek/soundboard-bundle` does not read them
yet.

## The volumes

A `Volume` is a whole percent, 0 to 100: never above the recording. `through()` hears one volume through another,
rounded down: 50 % through 50 % is 25 %.

A `Mixer` is one listener's choice: a master and a volume per `Channel`, music, ambience and effects. `level()`
gives what they hear of a sound played at a volume on a channel: the sound through the channel, then through the
master. Each player keeps their own mixer; the game master's choices never change it.
