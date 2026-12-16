<!-- phil-dev source-sha256=e6b7e2adedad95d770a79603616aab90d01f0cfb43ddc9c8136c33ef8fa90f32 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Progression\Exception\ProgressionException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidProgression` | Un nom, une courbe, une règle, un plafond, une saison, un jalon, une grâce, un calendrier, un rattrapage, une excuse, la clé d'une série partagée, une heure, un fuseau horaire, une date, un achat, un catalogue, une construction, un brouillon ou une forme stockée de brouillons est refusé | `"Player" is not a track name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.` |
| `UnknownTrack` | Une piste est demandée par un nom qu'aucune ne porte | `No track is named "author".` |
| `UnknownStreak` | Une série est demandée par un nom qu'aucune ne porte | `No streak is named "monthly".` |
| `DraftRefused` | On applique un personnage d'essai, ou un brouillon qui ne tient pas ensemble ; `$problems` dit pourquoi | `Draft "fighter" does not hold together: The build costs 8, more than the 7 experience it spends.` |
| `StreakRefused` | Une pause au-delà de la limite ou dans le passé, une invitation au-delà de la limite, une réponse d'un membre que la série partagée ne concerne pas | `The streak "daily" is paused at most 14 units in 2026.` |

Les motifs de verbes et les conditions de contexte d'une règle sont vérifiés par `tilttek/activity`, qui lève sa propre
`InvalidActivity`.
