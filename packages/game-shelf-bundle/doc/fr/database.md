<!-- phil-dev source-sha256=9c2ee735dee9daba6adf9de25c856b99c4a0c31a5ac9e4c5747e7e41d3d039e6 -->
# Base de données

Quatre tables, mappées par attributs sur les entités en lecture seule de `Tilttek\GameShelfBundle\Domain\Model` :

| Table | Contient |
|---|---|
| `tilttek_game_shelf_shelf` | Une ludothèque : son membre, qui la voit, qui voit la liste de souhaits, si ses jeux sont montrés aux soirées, et sa version. |
| `tilttek_game_shelf_copy` | Les exemplaires de chaque ludothèque, par position : le jeu, une colonne par statut, l'édition, l'endroit, s'il peut sortir de la maison et s'il a été importé. |
| `tilttek_game_shelf_wish` | Les souhaits de chaque ludothèque, dans l'ordre du membre : le jeu, une colonne par sorte et le niveau. |
| `tilttek_game_shelf_note` | Les notes de chaque ludothèque : le jeu, l'évaluation, le commentaire, les étiquettes et les parties. |

Les trois dernières partent avec leur ludothèque. Une application peut lire les entités en DQL ; elle écrit par
`GameShelves` seulement, puisque le stockage ne passe pas par le gestionnaire d'entités. Une requête qui nomme des
membres, par exemple qui offre un jeu en échange, vérifie elle-même `shelfVisibility`.

Les titres des jeux et les noms des membres ne sont pas gardés : les tables contiennent leurs identifiants.

## Écritures simultanées

`DbalShelfStore` implémente `Tilttek\GameShelf\Contract\ShelfStore`. Il compare la version dans le `UPDATE` lui-même, et
écrit les lignes qui diffèrent dans la même transaction. Une écriture qui trouve une autre version, une ludothèque créée
entre-temps, un interblocage ou un verrou tenu trop longtemps n'écrit rien et reçoit `ShelfConflict`. Les pages refont
le changement sur la ludothèque telle qu'elle est devenue.

Une ludothèque se lit en plusieurs requêtes. Sa version est relue après la dernière, et la lecture recommence quand elle
a bougé : aucune ludothèque n'est un mélange de deux versions.

Quand l'application ouvre sa propre transaction autour d'un changement, les événements sont distribués avant la fin de
celle-ci, et un interblocage la marque comme à annuler, puisque MySQL l'a déjà défaite. Le stockage lance alors
l'exception de Doctrine au lieu de `ShelfConflict` : l'application recommence toute sa transaction.

Le choix pour les soirées de jeux s'écrit à part, sans version : la dernière écriture l'emporte.

## Membres de plusieurs organisations

Un membre est connu par son seul identifiant dans toute la table. Une application de plusieurs organisations garde les
ludothèques de chacune dans sa propre base de données, ou donne à un membre une seule ludothèque pour toutes.
