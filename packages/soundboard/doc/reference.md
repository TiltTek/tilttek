# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Board` | The short sounds of a session and who plays them: `with()`, `without()`, `withPolicy()`, `effects()`, `play()`. |
| `Effect` | A short sound: key, name, source, duration, size, volume, emoji, hidden; `nameShownTo()`. |
| `EffectLimits` | How long and how heavy a short sound may be; `check()`. |
| `PlayPolicy` | The game master, and every player or the ones named; `allows()`. |
| `Ambience` | A loop and up to 20 layers. |
| `Layer` | A sound played again after a random gap between two bounds. |
| `AmbienceScheduler` | When the layers of an ambience play over a stretch: `plan()`. |
| `Cue` | A layer and the second it starts. |
| `Playlist` | Up to 200 tracks and their mode; `pass()`. |
| `Track` | A piece of a playlist, with its fades; `nameShownTo()`. |
| `PlaybackMode` | Sequential, shuffle, simultaneous, on demand. |
| `Mixer` | One listener's volumes: `withMaster()`, `withChannel()`, `channel()`, `level()`. |
| `Channel` | Music, ambience, effects. |
| `Volume` | A whole percent, 0 to 100; `through()`, `isSilent()`. |
| `Exception\SoundboardExceptionInterface` | Every exception of the library. |
| `Exception\InvalidSound` | A value out of its shape or its bounds, or a sound the board does not hold. |
| `Exception\PlayRefused` | A player the board does not let play. |
