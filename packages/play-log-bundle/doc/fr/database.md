<!-- phil-dev source-sha256=24615e3f4006267da5e58afe3da3ea9ed067f8f4c797b42023f0803be2199386 -->
# Base de données

Trois tables, mappées par attributs sur les entités en lecture seule de `Tilttek\PlayLogBundle\Domain\Model` :

| Table | Contient |
|---|---|
| `tilttek_play_log_play` | Une partie : son identifiant, son jeu, qui l'a notée, comment elle a fini, sa date en UTC, sa durée, son groupe, son lieu et sa version. |
| `tilttek_play_log_seat` | Les places de chaque partie, par position : le membre s'il y en a un, le score, la victoire et la confirmation. |
| `tilttek_play_log_refusal` | Les membres qui ont refusé leur place dans une partie. |

Les deux dernières partent avec leur partie. Une application peut lire les entités en DQL ; elle écrit par `PlayLog`
seulement, puisque le stockage ne passe pas par le gestionnaire d'entités.

Les noms des jeux et des membres ne sont pas gardés : les tables contiennent leurs identifiants.

## Écritures simultanées

`DbalPlayStore` implémente `Tilttek\PlayLog\Contract\PlayStore`. Il compare la version dans le `UPDATE` lui-même, et
écrit les places et les refus dans la même transaction. Une écriture qui trouve une autre version, un identifiant pris,
un interblocage ou un verrou tenu trop longtemps n'écrit rien et reçoit `PlayConflict`.

Une partie se lit avec ses places et ses refus en une seule requête : un membre qui vient de refuser n'est jamais lu
comme tenant la place.

Quand l'application ouvre sa propre transaction autour du carnet, les événements sont distribués avant la fin de
celle-ci, et un interblocage la marque comme à annuler, puisque MySQL l'a déjà défaite.

## Ce que coûte une lecture

Une liste lit une page de parties. Les statistiques lisent jusqu'à 10 000 parties, 200 à la fois, à chaque requête, et
une exportation aussi : limitez la fréquence des demandes d'un membre, comme l'application limite ses autres pages
coûteuses.

## Membres de plusieurs organisations

Une partie, un membre et un groupe sont connus par leur seul identifiant dans toute la table. Une application de
plusieurs organisations donne à chaque membre et à chaque groupe un identifiant unique parmi toutes.
