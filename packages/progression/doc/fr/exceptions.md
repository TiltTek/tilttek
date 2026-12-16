<!-- phil-dev source-sha256=1a1011a83918d4389186df85c42e427e4106be7671853bf40eb7f9c326d2caa8 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Progression\Exception\ProgressionException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidProgression` | Un nom, une courbe, une règle, un plafond, une saison, un jalon, une grâce, un calendrier, un rattrapage, une excuse, la clé d'une série partagée, une heure, un fuseau horaire ou une date est refusé | `"Player" is not a track name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.` |
| `UnknownTrack` | Une piste est demandée par un nom qu'aucune ne porte | `No track is named "author".` |
| `UnknownStreak` | Une série est demandée par un nom qu'aucune ne porte | `No streak is named "monthly".` |
| `StreakRefused` | Une pause au-delà de la limite ou dans le passé, une invitation au-delà de la limite, une réponse d'un membre que la série partagée ne concerne pas | `The streak "daily" is paused at most 14 units in 2026.` |

Les motifs de verbes et les conditions de contexte d'une règle sont vérifiés par `tilttek/activity`, qui lève sa propre
`InvalidActivity`.
