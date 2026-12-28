<!-- phil-dev source-sha256=6fb17c487fb0ec761233d63044a7fb4be6f72541a927cb5c7b9003e18090c0b3 -->
# Écrans

Sous le préfixe des routes. Chaque réponse est privée et n'est jamais gardée dans un cache. Un visiteur est envoyé à la
connexion du pare-feu.

| Page | Ce qu'elle fait |
|---|---|
| `/mine` | Les parties où le membre tient une place confirmée, 25 par page, par période, et les fichiers à emporter. |
| `/logged` | Les parties que le membre a notées, qu'il soit parmi les joueurs ou non. |
| `/groups/{group}` | Les parties d'un groupe où le membre joue. |
| `/to-confirm` | Les places que d'autres ont données au membre : confirmer ou refuser. |
| `/declined` | Les places que le membre a refusées, et la levée de chaque refus. |
| `/statistics`, `/groups/{group}/statistics` | Ce que les parties totalisent, par période. |
| `/add`, `/add/{game}` | À quel jeu on a joué, puis la partie. |
| `/play/{play}` | Une partie. |
| `/play/{play}/edit` | La correction et la suppression, pour le membre qui a noté la partie. |
| `/play/{play}/game` | Un autre jeu pour une partie notée sous le mauvais. |
| `/export.csv`, `/export.json` | Les parties de `/mine`, 10 000 au plus, de la période de l'adresse si elle en a une. |

## Une exportation pendant qu'on écrit

Une exportation lit les parties 200 à la fois. Une de ces parties notée, corrigée ou supprimée pendant ce temps peut
déplacer celles qui la suivent : une partie peut alors manquer au fichier, ou y être deux fois. Rien n'est perdu dans
le carnet : la même exportation demandée de nouveau, quand personne n'écrit, contient chaque partie une fois. Un
programme qui lit le fichier distingue deux parties par leur `id`.

## Qui lit une partie

Le membre qui l'a notée, ceux qui y tiennent une place, ceux qui en ont refusé une, et les membres de son groupe. Pour
toute autre personne, elle est introuvable, comme si elle n'existait pas. Une place pas encore confirmée se lit comme
celle d'un invité pour tout le monde, sauf son membre et la personne qui a noté la partie. Les statistiques d'un membre
ne sont que pour lui.

Quand le groupe d'une partie n'est pas un de ceux du lecteur, les pages disent « lue par un groupe dont vous ne faites
pas partie », jamais lequel. Dans les fichiers, `group` est alors vide et `other_group` vaut 1 en CSV, `true` en JSON.

## Noter une partie

Le formulaire montre quatre joueurs, le membre en premier ; le bouton « Plus de joueurs » ajoute quatre lignes, jusqu'à
100 places, et n'enregistre rien. Une ligne laissée à « Personne » est ignorée. Les joueurs proposés sont ceux que
donne `PlayerDirectory::companions()`, et les groupes ceux que donne `PlayerAccess::groups()`. Une date avant 1900 ou à
plus d'un jour dans le futur est refusée.

Le formulaire garde une clé tirée avec la page : envoyé deux fois, il note la partie une seule fois et la montre.
Envoyé de nouveau avec d'autres valeurs, il est refusé, et la partie déjà notée reste telle quelle.

Une correction garde les places que les membres ont confirmées, sauf si elle donne la partie à un groupe, ou à un
autre : ces places attendent de nouveau dans `/to-confirm`, le groupe les lit comme celles d'invités, et la partie
quitte les listes et les statistiques de ces membres jusqu'à ce qu'ils confirment. Les places que `PlayerConsent` permet
pour ce groupe restent confirmées. Une confirmation vaut pour le groupe que sa page montrait : elle est refusée, et dit
que la partie a changé, si la partie est passée à un autre entre-temps. Qui a refusé sa place n'est plus proposé. Une
correction faite sur une version plus ancienne est refusée, et dit que la partie a changé. Le champ de date ne montre
pas les secondes : laissé tel quel, la partie garde son moment, à la seconde près.

## Les statistiques

Elles lisent au plus 10 000 parties, les plus récentes d'abord, et disent quand il y en a plus. L'indice h est le plus
grand nombre de jeux joués au moins autant de fois que ce nombre : 5 quand cinq jeux ont été joués au moins cinq fois
chacun.

## Ce qu'une page répond

Un formulaire refusé est montré de nouveau avec sa raison et le statut 422. Un bouton refusé revient à sa page, qui dit
pourquoi. Un bouton dont le jeton CSRF manque ou est périmé reçoit le statut 403.
