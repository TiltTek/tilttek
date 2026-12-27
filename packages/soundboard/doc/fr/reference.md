<!-- phil-dev source-sha256=1999166768ad555bc9a400555e78504aab46a8aa412c7450f0f92dc0d25adf22 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Board` | Les sons courts d'une séance et qui les joue : `with()`, `without()`, `withPolicy()`, `effects()`, `play()`. |
| `Effect` | Un son court : clé, nom, source, durée, taille, volume, émoji, masqué ; `nameShownTo()`. |
| `EffectLimits` | La durée et la taille permises d'un son court ; `check()`. |
| `PlayPolicy` | Le meneur, et tous les joueurs ou ceux nommés ; `allows()`. |
| `Ambience` | Une boucle et jusqu'à 20 couches. |
| `LoopSpan` | La partie d'une boucle qui se répète : `$period`, `$overlap`. |
| `Layer` | Un son rejoué après un intervalle tiré entre deux bornes. |
| `AmbienceScheduler` | Quand les couches d'une ambiance jouent sur un tronçon : `plan()`. |
| `Cue` | Une couche et la seconde où elle commence. |
| `Playlist` | Jusqu'à 200 pistes et leur mode, leur fondu enchaîné et leur niveau ; `pass()`, `volumeOf()`. |
| `Crossfade` | Le temps pendant lequel deux sons s'entendent ensemble ; `overlap()`, `in()`, `out()`. |
| `Loudness` | L'intensité d'un enregistrement, en LUFS ; `volumeFor()`. |
| `Track` | Une pièce d'une liste de lecture, avec ses fondus et son intensité ; `nameShownTo()`, `levelled()`. |
| `PlaybackMode` | Séquentiel, mélangé, simultané, à la demande. |
| `Mixer` | Les volumes d'un auditeur : `withMaster()`, `withChannel()`, `channel()`, `level()`. |
| `Channel` | Musique, ambiance, effets. |
| `Volume` | Un pour cent entier, de 0 à 100 ; `through()`, `isSilent()`. |
| `Exception\SoundboardExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidSound` | Une valeur hors de sa forme ou de ses bornes, ou un son que la planche ne garde pas. |
| `Exception\PlayRefused` | Un joueur que la planche ne laisse pas jouer. |
