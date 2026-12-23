<!-- phil-dev source-sha256=428573a2d72161dca64dfe5e4cf5c54e2bbed471ba3769de4eeb2b27095690d2 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Ajouter les conseils de l'application | Construisez-les en `Tip` et passez `BuiltInTips::english()->with(...$tips)`, ou un recueil à vous, à `Advisor`. |
| Réécrire un conseil fourni | Donnez à `with()` ou à `merge()` un `Tip` avec son identifiant : il remplace celui qui est fourni, à sa place. |
| Retirer un conseil fourni | `without()` avec son identifiant. |
| Répondre à vos propres situations | Étiquetez vos conseils avec vos propres slugs, et offrez-les dans le formulaire avec `TipBook::tags()`. |
| Donner les conseils dans une autre langue | Construisez un recueil des mêmes identifiants dans cette langue, et choisissez-le selon la locale. |
| Conserver les conseils | Gardez l'identifiant, les textes, les étiquettes, les moments par valeur et les sources dans l'application, et reconstruisez les valeurs à partir d'eux. |
| Varier les conseils selon la séance | Passez l'identifiant de la séance comme graine ; gardez les identifiants montrés et passez-les dans `$exclude`. |

Le tirage entre conseils qui partagent autant d'étiquettes — la graine, un octet nul et l'identifiant, hachés avec
xxHash32 — fait partie du comportement : un changement le concernant changerait l'ordre des conseils, et serait annoncé
dans le CHANGELOG.
