<!-- phil-dev source-sha256=7e7dcfb39af9bbec220e8dab2c30685c1cb49ff1e7136dda431eda52b299a8fb -->
# Base de données

Quatre tables, mappées par attributs sur les entités en lecture seule de `Tilttek\GameNightBundle\Domain\Model` :

| Table | Contient |
|---|---|
| `tilttek_game_night_night` | Une soirée : son identifiant, son début et sa fin en UTC, son lieu, son animateur, son état et sa version. |
| `tilttek_game_night_table` | Les tables de chaque soirée, par position : les places, le jeu et qui la mène. |
| `tilttek_game_night_registration` | Les inscriptions de chaque soirée, dans leur ordre : le membre, son invité ou non, s'il attend, sa table et son vote. |
| `tilttek_game_night_candidate` | Les jeux proposés au vote de chaque soirée, par position. |

Les trois dernières partent avec leur soirée. Une application peut lire les entités en DQL ; elle écrit par `GameNights`
seulement, puisque le stockage ne passe pas par le gestionnaire d'entités.

Les noms des jeux, des membres et des lieux ne sont pas gardés : les tables contiennent leurs identifiants.

## Écritures simultanées

`DbalNightStore` implémente `Tilttek\GameNight\Contract\NightStore`. Il compare la version dans le `UPDATE` lui-même, et
écrit les tables, les inscriptions et les votes qui diffèrent dans la même transaction. Une écriture qui trouve une
autre version, un identifiant pris, un interblocage ou un verrou tenu trop longtemps n'écrit rien et reçoit
`NightConflict`. Les pages refont le changement sur la soirée telle qu'elle est devenue.

Elles essaient dix fois au plus, après des pauses tirées au hasard sous une limite qui double de 25 à 400
millisecondes : quand beaucoup de membres s'inscrivent à l'ouverture d'une soirée, des essais immédiats se heurteraient
encore et encore. Dans une mesure de cinquante inscriptions au même instant, sur MySQL et sur PostgreSQL, aucune n'a été
refusée : la moitié avait sa réponse en une demi-seconde, et la dernière en une seconde et demie. Les places vont à ceux
dont le changement est écrit en premier, ce qui n'est pas toujours l'ordre des clics.

`GameNights` seul ne fait qu'un essai : le code de l'application qui change une soirée pendant que des membres
s'inscrivent attrape `NightConflict` et recommence à partir de la soirée qu'il relit. Dans une transaction qui lit un
seul instant (`REPEATABLE READ`), seule une nouvelle transaction lit le changement.

Une soirée se lit en plusieurs requêtes. Sa version est relue après la dernière, et la lecture recommence quand elle a
bougé : aucune soirée n'est un mélange de deux versions.

Quand l'application ouvre sa propre transaction autour d'un changement, les événements sont distribués avant la fin de
celle-ci, et un interblocage la marque comme à annuler, puisque MySQL l'a déjà défaite. Le stockage lance alors
l'exception de Doctrine au lieu de `NightConflict` : l'application recommence toute sa transaction.

## Retirer une soirée

`NightCatalog::delete()` retire une soirée avec tout ce qu'elle contient, sans événement. Les pages ne retirent que des
brouillons.

## Membres de plusieurs organisations

Une soirée et un membre sont connus par leur seul identifiant dans toute la table, et `/upcoming` liste toutes les
soirées publiées. Une application de plusieurs organisations garde les soirées de chacune dans sa propre base de
données.
