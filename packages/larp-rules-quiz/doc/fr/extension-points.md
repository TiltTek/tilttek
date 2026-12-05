<!-- phil-dev source-sha256=7310067095d20dbae4977c4f04b9aeef5ef621957ee29bf11a66068f428e54e4 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les modifier, et son CHANGELOG explique comment.

| Pour | Faites |
|---|---|
| Garder les questionnaires | Implémentez `Contract\RulesQuizCatalogInterface` sur la source propre à l'application, ou construisez un `InMemoryRulesQuizCatalog` au démarrage à partir de la configuration. |
| Garder la progression | Implémentez `Contract\ProgressStoreInterface` sur la base de données de l'application, en enregistrant par-dessus la version, avec `Progress::toArray()` et `fromArray()`. |
| Poser un autre genre de question | Donnez à `RuleQuestion` n'importe quelle `Tilttek\Quiz\Contract\Question` : les questions à réponse saisie ou numérique de `tilttek/quiz`, ou une question propre à l'application. |
| Rejouer un tirage | Donnez à `RulesQuizzes` un `Drawer` bâti sur un `Random\Randomizer` à moteur initialisé par un germe. |
| Réagir à une réussite | Écoutez `Event\RulesQuizPassed` sur le répartiteur PSR-14 : ouvrez l'inscription, prévenez les organisateurs. |
| Réagir à une reprise | Écoutez `Event\RulesQuizToRetake` : proposez les règles à lire, rappelez-les au participant avant la partie. |
| Laisser un comptoir d'accueil décider | Lisez `RulesQuizzes::clearance()` : réussi sur la version courante des règles, ou pas encore. |
| Lier une section des règles | Transformez `RuleQuestion::$section` en lien vers la page des règles de l'application. |

## Ce que la bibliothèque ne fait pas

Elle n'affiche rien : l'application produit le rendu des questions, de la rétroaction et du résultat. Elle ne donne ni
points, ni insigne, ni classement pour un questionnaire de règles, et ses événements ne nomment aucun nombre de bonnes
réponses. Elle n'envoie aucun message et n'appelle aucun service. Elle ne garde aucune réponse, seulement si chacune
était juste. Elle ne chronomètre pas les questions : un questionnaire de règles se lit au rythme du participant.
