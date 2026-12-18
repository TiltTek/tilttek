# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Replay a scene or a shuffle | Pass a `Random\Randomizer` on a seeded engine to `AmbienceScheduler` or `Playlist::pass()` |
| Bound the short sounds otherwise | Pass your `EffectLimits` to the `Board` |
| Store, measure and serve the audio | Keep it in the application, or in `phil/audio`: the library holds only its source |
