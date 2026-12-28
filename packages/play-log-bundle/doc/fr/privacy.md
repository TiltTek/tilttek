<!-- phil-dev source-sha256=40aac036d43297beadd658da882aaa71a9c2e8ec0879c2d23e96837894064cbf -->
# Vie privée

## Ce qui est gardé d'un membre

| Où | Quoi |
|---|---|
| Une partie qu'il a notée | Son identifiant, le jeu, la date, la durée, le groupe et le lieu. |
| Une place | Son identifiant, son score, s'il a gagné, s'il a confirmé. |
| Un refus | Son identifiant, pour que personne ne le nomme de nouveau dans cette partie. |

Un invité n'a pas de nom : seulement un score et une victoire. Le lieu est une ligne que le membre écrit : le formulaire
demande « au club » plutôt qu'une adresse. Le bundle n'écrit aucun journal technique, sauf pour un écouteur qui échoue :
l'événement, la partie et l'erreur.

## Qui nomme qui

Un membre est nommé par ceux qui le connaissent : `PlayerDirectory::companions()` décide qui peut donner une place à
qui, et laisse de côté qui ne veut pas être trouvé. La place attend sa réponse, sauf si `PlayerConsent` dit qu'il a
accepté d'avance. Une place refusée devient celle d'un invité : le score et la victoire restent, puisqu'ils
appartiennent à la partie.

Un membre donne son accord à une partie et au groupe qui la lit. Quand la personne qui l'a notée la donne à un autre
groupe, sa place attend de nouveau, et ce groupe lit un invité jusqu'à sa réponse. Un accord donné d'avance par
`PlayerConsent` vaut pour le groupe pour lequel il a été donné. Le membre apprend qu'un groupe dont il ne fait pas
partie lit la partie, jamais lequel.

Les statistiques d'un membre montrent, dans la liste de ses partenaires, seulement les membres dont la place est
confirmée.

Un compte fermé et un membre bloqué ne sont nommés nulle part, dès que `PlayerDirectory::names()` les omet : « Un
membre » prend leur place dans une partie et dans les fichiers, et les statistiques les passent. La partie elle-même
reste : bloquer un membre cache son nom, pas ce qui a été joué.

## Exportation et effacement

Avec `phil/privacy-bundle` installé, le module `tilttek_play_log` répond aux demandes d'un membre dont le sujet des
données est l'identifiant que donne `PlayerAccess::member()`.

| Partie | Exportation | Effacement |
|---|---|---|
| Parties qu'il a notées | Le jeu, la date, la durée, le résultat, le groupe et s'il en fait partie, le lieu, le nombre de joueurs et sa propre place. | Supprimées, pour toutes les personnes qui y ont joué. |
| Places que d'autres lui ont données | La même chose, avec sa confirmation ou non ; un groupe dont il ne fait pas partie n'est pas nommé. | Deviennent celles d'un invité : le score et la victoire restent. |
| Refus | La partie, marquée comme refusée. | Supprimés. |

L'exportation compte les autres joueurs et n'en nomme aucun, puisque leur identité les concerne. Un effacement lancé
deux fois donne le même rapport. Chaque partie supprimée ou changée lance ses événements : une application qui en a
copié quelque chose efface sa copie.

Une exportation faite pendant qu'on écrit les parties du membre peut en manquer une, comme les fichiers des pages :
voir [Une exportation pendant qu'on écrit](screens.md#une-exportation-pendant-quon-écrit).

## Combien de temps

Le bundle ne supprime rien de lui-même : une partie est un souvenir que ses membres gardent. Une application qui fixe
une limite supprime les parties par `PlayLog::delete()`.
