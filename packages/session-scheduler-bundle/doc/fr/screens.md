<!-- phil-dev source-sha256=19bf9191e1f3133ff5cad15be49ac9e5b9cc63b1ab4d2637a0b3eba1b2dbd246 -->
# Écrans

Les chemins suivent le préfixe des routes. Un visiteur est envoyé à la connexion du pare-feu. Une série ou une séance
d'une autre table répond 404, comme une qui n'existe pas.

## Pour un membre d'une table

| Page | Ce qu'elle montre |
|---|---|
| `/coming` | Les séances prévues à venir où il joue ou qu'il mène, avec les boutons pour répondre. |
| `/series` | Les séries où il joue ou qu'il mène. |
| `/series/{series}` | Sa règle, ses joueurs, ses 50 prochaines séances et ses 10 dernières. |
| `/session/{session}` | Quand elle a lieu, qui vient, et sa réponse. |
| `/calendar` | Son [adresse de calendrier](calendar.md). |

Un membre ne répond que pour lui-même, jusqu'au début de la séance. Une absence annoncée après le préavis de la série
est marquée en retard : le membre et les maîtres de jeu le lisent, les autres joueurs lisent « absent ».

## Pour le maître de jeu d'une série

| Page | Ce qu'elle fait |
|---|---|
| `/new`, `/new/{campaign}` | Crée une série pour une des campagnes que `CampaignDirectory::runBy()` lui donne. |
| `/series/{series}/edit` | Change la règle, la durée, les joueurs, le quorum, le préavis, le rappel, ou transmet la série. Les séances prévues gardent leur date. |
| `/series/{series}/plan` | Prévoit les séances de la règle jusqu'à un jour, 100 au plus à la fois. |
| `/series/{series}/add` | Ajoute une séance, à n'importe quelle date à venir. |
| `/series/{series}/dates` | Soumet jusqu'à 8 dates aux membres pour une nouvelle séance, quand `date_proposer` est réglé. |
| `/session/{session}/move` | Déplace une séance. Les réponses sont effacées. |
| `/session/{session}/postpone` | Déplace une séance et toutes les suivantes d'autant de jours. |
| `/session/{session}/substitute` | Confie une séance à un membre de la campagne qui ne joue pas dans la série, ou la reprend. |
| `/session/{session}/propose` | Soumet des jours libres aux membres, quand `date_proposer` est réglé. |

La page d'une séance l'annule aussi, une fois une case cochée, et la marque tenue une fois qu'elle a commencé. Le
remplaçant peut aussi la marquer tenue ; il lit cette séance, et rien d'autre de la série.

Le formulaire d'une série écrit les règles habituelles : toutes les une à quatre semaines, ou tous les mois, le même
jour de la semaine ou le même jour du mois. Une série à qui l'application a donné une autre règle la garde, sous le
choix « Aux dates d'une règle qui lui est propre » ; un dernier jour écrit là y met fin, à la place d'un nombre de
séances.

## Ce que fait chaque page

Les réponses sont privées et ne restent dans aucun cache. Un formulaire refusé est montré de nouveau avec sa raison et
le statut 422. Un bouton refusé ramène à la séance, qui dit pourquoi. Un bouton dont le jeton CSRF manque ou est trop
vieux reçoit le statut 403. Le formulaire d'une nouvelle série garde une clé tirée avec la page : envoyé deux fois, il
crée une seule série. Celui qui modifie une série garde la version qu'il montrait : quand quelqu'un d'autre l'a modifiée
entre-temps, il est refusé plutôt que de défaire ce changement. Ceux qui déplacent une séance, la reportent, la confient
à un remplaçant ou l'annulent font de même avec la version de la séance : une réponse donnée entre-temps compte comme un
changement, puisqu'une nouvelle date efface les réponses. Un report vérifie la séance d'où il part, pas les suivantes, que
sa page ne montre pas.

Un changement fait pendant que quelqu'un d'autre modifie la même séance est refait, cinq fois au plus, avant que la page
le dise.

## Vos propres gabarits

Une application qui remplace `_confirmed.html.twig` garde son champ caché `version`, dont le gabarit reçoit la valeur ;
sans lui, la séance n'est jamais annulée et la page dit que quelqu'un d'autre l'a modifiée. Les autres formulaires sont
écrits avec `form_rest()`, qui ajoute le champ.
