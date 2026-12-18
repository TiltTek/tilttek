<!-- phil-dev source-sha256=92fcf50966f9810fef26145447b31a446515c75e808334ef0b6683dd0b8e0df5 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Board` | Les sons courts d'une séance et qui les joue : `with()`, `without()`, `withPolicy()`, `effects()`, `play()`. |
| `Effect` | Un son court : clé, nom, source, durée, taille, volume, émoji, masqué ; `nameShownTo()`. |
| `EffectLimits` | La durée et la taille permises d'un son court ; `check()`. |
| `PlayPolicy` | Le meneur, et tous les joueurs ou ceux nommés ; `allows()`. |
| `Ambience` | Une boucle et jusqu'à 20 couches. |
| `Layer` | Un son rejoué après un intervalle tiré entre deux bornes. |
| `AmbienceScheduler` | Quand les couches d'une ambiance jouent sur un tronçon : `plan()`. |
| `Cue` | Une couche et la seconde où elle commence. |
| `Playlist` | Jusqu'à 200 pistes et leur mode ; `pass()`. |
| `Track` | Une pièce d'une liste de lecture, avec ses fondus ; `nameShownTo()`. |
| `PlaybackMode` | Séquentiel, mélangé, simultané, à la demande. |
| `Mixer` | Les volumes d'un auditeur : `withMaster()`, `withChannel()`, `channel()`, `level()`. |
| `Channel` | Musique, ambiance, effets. |
| `Volume` | Un pour cent entier, de 0 à 100 ; `through()`, `isSilent()`. |
| `Exception\SoundboardExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidSound` | Une valeur hors de sa forme ou de ses bornes, ou un son que la planche ne garde pas. |
| `Exception\PlayRefused` | Un joueur que la planche ne laisse pas jouer. |
