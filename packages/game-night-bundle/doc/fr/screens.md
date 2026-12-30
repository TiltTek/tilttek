<!-- phil-dev source-sha256=914dcbd32e42ce80bebc86bbdfa0a1fe8b2669c08007a94bf3310628ca9a0819 -->
# Écrans

Sous le préfixe des routes. Chaque réponse est privée et n'est jamais gardée dans un cache. Un visiteur est envoyé à la
connexion du pare-feu.

| Page | Pour qui | Ce qu'elle fait |
|---|---|---|
| `/upcoming` | Les membres | Les soirées publiées qui ne sont pas finies, la prochaine d'abord, 20 par page. |
| `/mine` | Les membres | Les soirées où le membre s'est inscrit, la plus récente d'abord. |
| `/night/{night}` | Les membres | Une soirée : leur place, les tables et le vote. |
| `/night/{night}/suggestions` | Qui a une place, qui anime la soirée | Les jeux qui conviennent à une table ou à un nombre de joueurs. |
| `/hosted` | Les membres | Les soirées que le membre anime, ou toutes pour qui les gère. |
| `/plan` | Qui prévoit des soirées | Un nouveau brouillon. |
| `/night/{night}/again` | Qui anime la soirée et en prévoit | Un autre brouillon comme elle. |
| `/night/{night}/manage` | Qui anime la soirée | Sa publication, ses tables, son vote, ses inscriptions et son annulation. |
| `/night/{night}/tables/add`, `/night/{night}/table/{table}` | Qui anime la soirée | Une table : son jeu, ses places et qui la mène. |
| `/night/{night}/games` | Qui anime la soirée | Une recherche dans le catalogue, pour le vote, une table ou une partie jouée. |
| `/night/{night}/played/{game}` | Qui anime la soirée | Une partie jouée, envoyée au carnet de parties. |

## Qui anime une soirée

Son animateur, et chaque membre pour qui `NightAccess::manages()` répond oui. Seul un gestionnaire choisit un autre
animateur. Un brouillon n'existe que pour ceux qui l'animent : pour toute autre personne, il est introuvable, comme s'il
n'existait pas.

Le menu montre « Soirées que j'anime » à qui prévoit des soirées et à chaque membre qui en anime une, même sans le droit
d'en prévoir : un gestionnaire a pu lui confier la soirée.

## Qui lit les noms

Les noms des membres inscrits, où ils s'assoient et quels jeux ils peuvent apporter sont pour ceux qui ont une place à
la soirée et pour ceux qui l'animent. Un membre qui attend, ou qui n'est pas inscrit, lit seulement les places prises.
Le nom de l'animateur et de qui mène une table sont pour tous les membres. `MemberDirectory::names()` sait qui regarde,
et peut omettre un membre que cette personne a bloqué, qui se lit alors « Un membre ». Le vote montre ce que chaque jeu
a reçu, le même à tout le monde.

## S'inscrire

Une inscription prend une place, ou deux avec un invité. Elle les a quand elles sont libres et que personne n'attend ;
sinon elle attend, dans l'ordre des inscriptions. La première personne en attente est servie d'abord : un membre qui
attend deux places fait attendre ceux qui le suivent. Pour ajouter ou retirer un invité, un membre se désinscrit et
s'inscrit de nouveau, à la fin de la liste.

Les inscriptions, les tables et les votes ferment au début de la soirée.

## Une autre soirée comme une autre

Le formulaire s'ouvre une semaine après la soirée, ou autant de semaines qu'il faut pour être dans le futur, à la même
heure du jour. La nouvelle soirée reprend les tables, leurs places et leurs jeux. Elle ne reprend ni les personnes qui
les menaient, à qui on n'a rien demandé, ni le vote, ni un jeu que le catalogue n'offre plus.

## Les suggestions

Pour une table, elles comptent les membres assis là et leurs jeux, ou ses places tant qu'elle est vide. Pour tout le
monde, elles comptent quatre joueurs tant que le formulaire ne dit pas un autre nombre, et les jeux de tous ceux qui ont
une place. Le temps est celui de la soirée entière. Un jeu dont le catalogue ne connaît pas le nombre de joueurs n'est
pas suggéré.

Ceux qui animent la soirée peuvent cocher « La fin ne bouge pas », pour une salle qui ferme à heure fixe. Le temps est
alors celui qui reste avant la fin, moins les minutes qu'ils gardent pour préparer et ranger, et la page montre deux
listes : les jeux qui finissent à temps, selon leur durée la plus longue, et ceux dont le catalogue ne connaît pas la
durée. Avant le début, le temps qui reste est celui de la soirée entière. Le choix reste dans l'adresse
(`fixed=1&reserved=15`) et n'est pas gardé avec la soirée ; pour un membre qui ne l'anime pas, l'adresse ne change rien.

## Les parties jouées

Une fois commencée une soirée publiée, et quand l'application nomme un `play_journal`, un jeu trouvé par la recherche
ouvre un formulaire : la table, les joueurs parmi ceux qui ont une place, leurs invités et la durée. Le bundle n'en
garde rien. Le même formulaire envoyé deux fois envoie la même partie, sous un seul identifiant : le carnet de parties
garde la première et laisse la deuxième. La page ouverte de nouveau note une autre partie. Une partie notée par erreur se
corrige ou se retire dans le carnet.

## Ce qu'une page répond

Un formulaire refusé est montré de nouveau avec sa raison et le statut 422. Un bouton refusé revient à sa page, qui dit
pourquoi. Un bouton dont le jeton CSRF manque ou est périmé reçoit le statut 403. Un formulaire qui prévoit une
soirée, ajoute une table ou note une partie garde une clé tirée avec la page : envoyé deux fois, il le fait une seule
fois.

Un bouton pressé pendant que quelqu'un d'autre change la soirée est essayé de nouveau après une courte pause, dix fois
au plus, avant que la page dise que la soirée a changé. Un formulaire qui change une table est refusé avec les mêmes
mots quand quelqu'un d'autre a changé cette table depuis l'ouverture de la page, pour que deux animateurs ne défassent
jamais le travail l'un de l'autre ; une inscription entre-temps ne compte pas. Une page qui trouve la soirée changée à
chacune de cinq lectures répond 503, à redemander une seconde plus tard.
