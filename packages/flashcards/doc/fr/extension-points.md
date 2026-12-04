<!-- phil-dev source-sha256=adb60bbd87431b672948f0f4b4ab25f14ec33900f4ce60ad25cc4a035286a396 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les paquets | Construisez-les à partir des règles et des tables que l'application lit au démarrage, ou gardez leurs cartes. |
| Garder les horaires et les journaux | Stockez les `Card` et les `ReviewLog` de `phil/spaced-repetition`, par apprenant et par identifiant de carte. |
| Changer la planification | Passez à `Study` un `Scheduler` avec d'autres `Parameters` : rétention, étapes, intervalle maximal, poids entraînés. |
| Tirer des cartes d'une autre matière | Construisez des `Flashcard` avec `Flashcard::custom()`, ou avec un identifiant bien à vous. |
| Dire qui peut étudier quoi | Vérifiez-le dans l'application avant d'appeler `Study`. |

## Des identifiants bien à vous

Une source de cartes que la bibliothèque ne connaît pas donne des identifiants sous un préfixe bien à elle —
`handout/`, `npc/` —, jamais sous `rule/`, `table/` ou `custom/`, et nomme la matière, non son texte : un identifiant
qui change avec le texte perd l'horaire à chaque correction. `Flashcard::fingerprint()` sert à voir ce qui a changé.

## Ce que la bibliothèque ne fait pas

Elle ne garde aucun état, n'envoie aucun message et n'appelle aucun service : un paquet se construit en mémoire, et une
session lit les horaires donnés. Une application qui montre un paquet à de nombreux apprenants le construit une fois au
démarrage, ou met ses cartes en cache ; les horaires se lisent par apprenant, une page à la fois par session.
