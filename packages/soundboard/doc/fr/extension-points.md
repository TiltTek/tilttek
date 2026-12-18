<!-- phil-dev source-sha256=39f90af3f5882b7612ff5a25fe2c7fd6b46944320376ce8401ff6d0a24463d39 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Rejouer une scène ou un mélange | Passez un `Random\Randomizer` sur un moteur à graine à `AmbienceScheduler` ou à `Playlist::pass()` |
| Borner autrement les sons courts | Passez vos `EffectLimits` à la `Board` |
| Ranger, mesurer et servir l'audio | Gardez-le dans l'application, ou dans `phil/audio` : la bibliothèque n'en garde que la source |
