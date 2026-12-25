<!-- phil-dev source-sha256=7d7b9cadd58a841d11492f9133d72b76e5227db97768262ead2e7437a5fce237 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder la campagne | Implémentez `Contract\WestMarchesStoreInterface` ; le service vérifie chaque règle avant d'écrire, `saveCharacter()`, `saveOuting()`, `saveRegion()` et `saveCorrectedReport()` refusent un enregistrement qui ne suit pas la révision gardée, un enregistrement neuf étant à la révision 1, et `saveSignup()` et `saveReport()` gardent tous leurs enregistrements ou aucun, dans une seule transaction. `openOutings()` et `reports()` sont lus sur la plupart des pages : répondez à chacun par une seule requête. |
| Répartir la charge | Passez `maxScheduledPerGameMaster` à `WestMarches`, et lisez `load()` pour montrer qui porte quoi. |
| Garder des récompenses égales | Lisez `rewards()`, et comparez les moyennes par personnage. |
| Donner une place qui se libère | Montrez `waitingList()` au meneur de la sortie, puis appelez `admit()` avec le personnage qu'il choisit. |
| Corriger un texte | Gardez la révision lue dans le formulaire, et passez-la à `correctCharacter()`, `correctRegion()`, `correctOuting()` ou `correctReport()`. |
| Choisir qui lit une page | Passez `Perspective::GameMaster` ou `Perspective::Players` à `map()`, `reports()` ou `reportOf()`. |
| Décider qui peut agir | Le service vérifie les meneurs qu'on lui donne, pas qui est connecté : voir [Qui peut demander](west-marches.md#qui-peut-demander). `retireCharacter()`, par exemple, est pour son joueur ou un meneur. |
| Montrer le tableau | Lisez `board()` : `Outing::isReady()` dit si assez de joueurs sont inscrits, `Outing::isFull()` si le groupe est complet, `Outing::suits()` si un niveau est dans la plage conseillée. |
