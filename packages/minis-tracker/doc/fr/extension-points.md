<!-- phil-dev source-sha256=fd5c183a8a1ce4516c52747af90208e05cdada656632f82e38b42e7865ba1833 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les collections | Implémentez `Contract\MinisStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveMiniature()` refuse une entrée qui ne suit pas la révision gardée, et `removeMiniature()` oublie aussi ses photos et son historique. |
| Garder les photos | Rangez l'image dans le stockage de l'application, et passez sa clé ou son adresse comme `Photo::$location`. |
| Montrer une armée ou une recette | Lisez `Miniature::$army` dans tilttek/wargame-army et `Miniature::$recipes` dans tilttek/paint-recipes. |
| Montrer le progrès du mois | Passez à `reached()` le premier instant du mois et le premier du mois suivant. |
