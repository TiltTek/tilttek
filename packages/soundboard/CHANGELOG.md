# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/soundboard` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `LoopSpan`, given to an `Ambience`: the part of its loop that repeats, with a crossfade over the seam if wanted, so
  that a player schedules each turn itself and leaves no gap.
- `Crossfade`, given to a `Playlist`: how long a track and the next are heard together, and the gain of each.
- `Loudness`, measured by the application, on a `Track` and as the `level` of a `Playlist`: `Playlist::volumeOf()`
  brings the tracks louder than the level down to it.
- The library gives the values; the player of `tilttek/soundboard-bundle` does not read them yet.

## 0.1.0-alpha - 2026-12-18

### Added

- `Effect`, `EffectLimits`, `Board` and `PlayPolicy`: short sounds of 5.2 seconds and 512 KiB by default, with a
  volume, an emoji and a name the players may not see; up to 100 a board, played by the game master and every player
  or the ones named, the player checked before the key.
- `Ambience`, `Layer`, `AmbienceScheduler` and `Cue`: a loop and up to 20 layers, each played again after a gap of 1
  to 3 600 seconds drawn by the randomizer given; the cues of a stretch of up to a day.
- `Playlist`, `Track` and `PlaybackMode`: up to 200 tracks played in order, shuffled, all at once or on demand, with
  fades of up to 30 seconds.
- `Mixer`, `Channel` and `Volume`: a listener's master and channel volumes, in whole percent, never above the
  recording.
- `Exception\SoundboardExceptionInterface`, `Exception\InvalidSound` and `Exception\PlayRefused`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
