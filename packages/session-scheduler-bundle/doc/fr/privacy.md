<!-- phil-dev source-sha256=39fccce322e399b06598139ae60d0e2d17cf0a710f9ee7f8736c0e353c93296b -->
# Vie privée

## Ce qui est gardé d'un membre

| Où | Quoi |
|---|---|
| Une série où il joue ou qu'il mène | Son identifiant. |
| Une séance qu'il mène à la place d'un autre | Son identifiant. |
| Une réponse | Son identifiant, et s'il vient, s'il est absent ou s'il l'a dit en retard. |
| Un rappel remis | Son identifiant et le début de la séance, jusqu'à ce qu'elle commence. |
| Une adresse de calendrier | Son identifiant, l'empreinte de son secret et quand elle a été tirée. |

Aucune raison n'est demandée pour une absence, et aucune n'est gardée. Les noms des membres ne sont pas gardés :
l'application les donne. Le bundle n'écrit au journal qu'un écouteur ou un rappel qui échoue : l'événement, la série ou
la séance, et l'erreur.

## Qui lit quoi

Le maître de jeu, les joueurs et le remplaçant d'une séance lisent qui y vient. Seuls le membre et les maîtres de jeu
lisent qu'une absence est tardive. Personne hors de la table ne lit qu'une séance existe. Quiconque tient une [adresse
de calendrier](calendar.md) lit les dates et les campagnes de son membre.

## Exportation et effacement

Avec `phil/privacy-bundle` installé, le module `tilttek_session_scheduler` répond aux demandes d'un membre dont le sujet
des données est l'identifiant que donne `SessionAccess::member()`. Sans lui, appelez `MemberForgetter::forget()` quand
un compte ferme.

| Partie | Exportation | Effacement |
|---|---|---|
| Séries où il joue | La campagne, la première séance, le fuseau horaire et la règle. | Il les quitte. Le quorum baisse avec le nombre de joueurs quand il le faut. |
| Séries qu'il mène | La même chose, marquées comme menées par lui. | La série reste, sous le maître de jeu `forgotten-game-master`, montré comme « Un membre ». Ses séances à venir sont annulées. |
| Séances menées pour un autre | Le début et le statut. | La séance revient au maître de jeu de la série. |
| Réponses | La séance, son début et la réponse. | Effacées, celles des séances passées aussi. |
| Adresse de calendrier | Quand elle a été tirée. | Effacée. |
| Rappels remis | Laissés de côté : ils n'en disent pas plus que les séances. | Effacés. |

L'exportation ne nomme personne d'autre. Les événements de la bibliothèque disent aux joueurs ce qui change pour eux.
Pour garder les séances d'un maître de jeu qui part, transmettez d'abord sa série, sur sa page ou avec
`SessionScheduler::changeSeries()`. Un effacement fait deux fois donne le même rapport.

## Combien de temps

Le bundle n'efface de lui-même aucune séance passée. Une application qui fixe une limite efface les lignes de
`tilttek_session_scheduler_session` commencées avant elle, dont les réponses partent avec elles.
