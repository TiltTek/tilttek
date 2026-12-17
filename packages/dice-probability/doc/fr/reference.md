<!-- phil-dev source-sha256=8833c4597428f6e783324b7f6cdcf56042e1e88160c044e0da0624bb7b5d4ca7 -->
# Référence

| Type | Rôle |
|---|---|
| `Probabilities` | Le point d'entrée : `distribution()`, `compare()`, `duels()`, `chance()` et `combinations()` |
| `Settings` | La profondeur d'explosion, la limite de travail, les échantillons, le germe, la limite de dés et la limite de travail des groupes d'une estimation |
| `Distribution` | Chaque valeur d'une expression et son poids ; probabilités, au moins, au plus, moyenne, variance, écart type |
| `Outcome` | Une valeur d'une distribution avec sa probabilité, au moins et au plus |
| `Versus` | Deux distributions l'une contre l'autre : la première plus haute, une égalité, la seconde plus haute |
| `Duels` | Des distributions nommées deux à deux, et le cycle des dés intransitifs |
| `Chance` | La probabilité d'un événement, et en un certain nombre de tours |
| `Combination` | Les faces derrière un total et les jets qui les donnent |
| `Estimate` | Comment un résultat estimé a été tiré, et sa marge |
| `EstimateReason` | `TooLarge` ou `Unsupported` |
| `Exact\Natural` | Un nombre naturel de toute taille |
| `Exact\Fraction` | Un nombre rationnel exact |
| `Event\Event` | Ce que les faces d'un ensemble montrent ou non |
| `Event\Faces` | Les faces d'un ensemble, comptées par valeur |
| `Event\Count` | Combien de dés montrent une face, comparé à un nombre |
| `Event\Distinct` | Combien de valeurs différentes les dés montrent |
| `Event\OfAKind` | Un double, un triple, ou plus de dés identiques |
| `Event\Straight` | Des valeurs consécutives |
| `Event\AllEqual`, `Event\AllDifferent`, `Event\AllMatch` | Tous les dés identiques, tous différents, ou tous conformes |
| `Event\AnyOf`, `Event\AllOf`, `Event\Not` | Des événements composés |
| `Exception\ProbabilityException` | L'interface des exceptions de la bibliothèque |
| `Exception\CannotCompute` | Aucune distribution ni probabilité ne peut être donnée |

Les classes de `Computation\` (le calculateur, ses poids, son budget, les multiensembles, les combinaisons et
l'échantillonneur) sont internes.
