<!-- phil-dev source-sha256=565318041757f869393e7af18586864b74f2d0c8e9c0c20a39fe298171d57026 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Garder les détails et les messages ailleurs | Réglez `store: service` et enregistrez trois services : `TableDetailsStore` et `ApplicationMessages` de `Tilttek\LookingForGroup\Contract`, et `Domain\Contract\RecordLedger`, qui a écrit quoi : son `add()` refuse en une seule étape un identifiant déjà pris, comme un `INSERT` sous une clé unique. |
| Écrire ensemble une annonce et ses détails dans ces magasins | Enregistrez un service `Domain\Contract\UnitOfWork` ; sans lui, chacun est écrit seul. |
| Choisir les systèmes qu'une annonce peut nommer | Enregistrez le service `Tilttek\RpgSystems\Systems` avec les systèmes de l'application, ou une partie d'entre eux. |
| Demander un outil de sécurité aux tables | Réglez `safety_tool_policy`. |
| Vérifier la participation, les blocages et les âges | Configurez `phil/matchmaking-bundle` : le bundle appelle son `Matchmaking` et ne change aucune de ses règles. |
| Aviser une personne candidate de la réponse | Écoutez les événements de `phil/matchmaking-bundle`, `PartnersIntroduced` et `ResponseDeclined`. |
| Afficher une annonce | Lisez chaque `Domain\TableMatch` des `Domain\TableMatches` que rend une recherche : l'annonce sans auteur ni lieu exact, ses détails et les minutes partagées. |

Le service `Tilttek\LookingForGroupBundle\Application\LookingForGroup` est public, pour les contrôleurs de
l'application. Les noms sous `Domain` sont ceux de `Tilttek\LookingForGroupBundle`.
