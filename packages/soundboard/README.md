# tilttek/soundboard

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/soundboard/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/soundboard)

**Ambiences and sound effects for a session: a background loop with random sounds layered over it, and short sounds
played by those allowed.**

tilttek/soundboard is a plain PHP library for the game master who sets the mood of a table. A scene has its
ambience: a loop that never stops, the wind in the trees, and sounds laid over it, a crow, a branch that cracks, each
drawn again after a random gap so that the forest never sounds the same twice. A board holds the short sounds of the
session, a door that slams, a dragon that roars, each bounded in length and size, and plays them for the game master
and the players the board lets in. A listener sets their own volumes, per channel, without touching anyone else's.

The library decides what plays, when and how loud; it holds the application's reference to each audio file and
never reads the file. Storing, measuring and serving the audio is the application's, or `phil/audio`'s.

- **Layered ambiences**: a loop and up to 20 layers, each played again after a gap drawn between two bounds, 1 to
  3 600 seconds; a plan of the cues over a stretch of up to a day, replayed by a seeded randomizer.
- **Bounded short sounds**: 5.2 seconds and 512 KiB by default, as Discord's soundboard, a volume and an emoji;
  100 sounds a board.
- **Played by those allowed**: the game master always, then every player or only the ones named.
- **Playlists**: sequential, shuffled, simultaneous or started on demand, as Foundry VTT's, with fades of up to 30
  seconds; up to 200 tracks.
- **Hidden names**: a sound or a track the players hear without seeing what it is.
- **Per-listener volumes**: a master and one volume per channel — music, ambience, effects — in whole percent, never
  louder than the recording.
- **Worker-safe**: immutable values, a scheduler that keeps only its randomizer.

## Status

| Part | State |
|---|---|
| `Effect`, `EffectLimits`, `Board`, `PlayPolicy`: the short sounds and who plays them | Implemented and tested |
| `Ambience`, `LoopSpan`, `Layer`, `AmbienceScheduler`, `Cue`: the layered ambiences | Implemented and tested |
| `Playlist`, `Track`, `PlaybackMode`, `Crossfade`, `Loudness`: the playlists | Implemented and tested |
| `Mixer`, `Channel`, `Volume`: the volumes of a listener | Implemented and tested |
| The player of the browser and the remote control of the game master | In `tilttek/soundboard-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Sounds](doc/sounds.md) | The board, the ambiences, the playlists and the volumes. |
| [Exceptions](doc/exceptions.md) | What the library throws, and when. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Testing](doc/testing.md) | The package's tests. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/soundboard
```

```php
use Tilttek\Soundboard\Ambience;
use Tilttek\Soundboard\AmbienceScheduler;
use Tilttek\Soundboard\Board;
use Tilttek\Soundboard\Effect;
use Tilttek\Soundboard\Layer;
use Tilttek\Soundboard\PlayPolicy;

$board = new Board(new PlayPolicy('game-master', ['ana']))
    ->with(new Effect('roar', 'Dragon roars', 'sounds/roar.ogg', 3_100, 210_000, emoji: '🐉'));
$effect = $board->play('roar', 'ana'); // PlayRefused for a player the board does not let in

$forest = new Ambience('Forest', 'loops/forest.ogg', [new Layer('sounds/crow.ogg', 20, 90)]);
foreach (new AmbienceScheduler()->plan($forest, 0, 600) as $cue) {
    // start $cue->layer->source at $cue->second
}
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
