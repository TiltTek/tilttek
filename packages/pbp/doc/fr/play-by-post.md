<!-- phil-dev source-sha256=d1204e637ca502528a0507b231587b3c0ac51cb0e0a9e0624d5079dce7601477 -->
# Jeu par messages

## Parties et joueurs

Une `Game` a un seul meneur, qui la mène et n'y joue aucun personnage. Elle annonce son rythme, `paceHours`, le temps
qu'un joueur prend pour répondre : 24 pour un message par jour, jusqu'à 720. Elle fixe aussi `archiveAfterDays`,
combien de temps une scène reste ouverte après sa dernière activité, et `linksAllowed`, à false pour refuser tout
message qui porte une adresse web.

Le meneur assoit chaque `Player` avec le personnage qu'il joue : l'identifiant de la fiche du personnage, gardé sur
chacun de ses messages en personnage, et son nom, qui les signe. Une partie assoit 50 joueurs, chaque membre et chaque
personnage une fois. `unseat()` retire un joueur une fois qu'il est sorti de toutes les scènes ouvertes ; ses messages
restent dans les fils.

## Scènes

Le meneur ouvre une `Scene` avec les joueurs qu'elle concerne ; seuls le meneur et ces participants la lisent et y
écrivent. `invite()` et `uninvite()` changent les participants tant que la scène est ouverte. Un joueur retiré d'une
scène ne la lit plus. Une scène compte 20 participants et 10 000 messages.

| Mode | Qui écrit en personnage |
|---|---|
| `TurnMode::Free` | N'importe quel participant, n'importe quand. |
| `TurnMode::Ordered` | Le participant dont c'est le tour, dans l'ordre où ils ont été invités ; le tour passe ensuite au suivant. |

Le meneur écrit n'importe quand dans les deux modes, et les messages hors personnage et les chuchotements n'attendent
aucun tour.

## Les messages et qui les lit

| Genre | Parle comme | Lu par |
|---|---|---|
| `PostKind::InCharacter` | Le personnage de l'auteur ; pour le meneur, le personnage non joueur nommé par `npc`. | Toute la scène. |
| `PostKind::Emote` | Le même, pour ce que fait le personnage. | Toute la scène. |
| `PostKind::OutOfCharacter` | Le membre, en discussion de table. | Toute la scène. |
| `PostKind::Whisper` | Le membre, aux destinataires qu'il nomme parmi la scène. | L'auteur, les destinataires et le meneur. |

Les messages sont numérotés à partir de 1 dans chaque scène, et datés dans l'ordre : un message ne vient jamais avant la
dernière activité de sa scène. Un message envoyé `silent` demande à l'application de ne notifier personne. `thread()`
donne les messages comme un membre les lit.

L'auteur modifie le corps d'un message, qui garde l'heure de la modification. Le meneur cache un message avec sa
raison : les joueurs ne le lisent plus, le meneur toujours. Un message caché n'est pas modifié.

## Dés

Chaque `[roll]...[/roll]` d'un corps, la balise des jeux sur forum, contient une expression de tilttek/dice : `1d20+5`,
`4d6kh3`, `8d10c[>=6]`. Le service la lance à l'envoi du message, avec le `Random\Randomizer` qu'il a reçu, et garde un
`Roll` avec l'expression telle qu'écrite, sa forme canonique, ce que chaque instruction a donné et chaque dé. Une
expression qui ne se lit pas fait refuser le message. Un message lance 20 expressions au plus.

Un message qui a lancé des dés n'est jamais modifié, et une modification qui écrit `[roll]` est refusée : les dés
restent comme ils sont tombés, sous les mots avec lesquels ils ont été lancés. Pour en dire plus, on écrit de nouveau.

## Tours, rythme et absences

`turn()` dit, dans une scène ouverte jouée à tour de rôle, à qui c'est le tour, depuis quand, et pour quand la table
attend son message : le début du tour plus le rythme de la partie. Un participant parti pour une `Absence` déclarée est
passé, et le tour va au suivant présent, à partir du même début. Le meneur passe le tour d'un joueur en retard avec
`skipTurn()`.

`pace()` dit, pour chaque joueur, quand il a écrit pour la dernière fois, quand la table attend son prochain message,
s'il est absent et s'il est en retard. Une scène ouverte attend un joueur à son tour en mode à tour de rôle ; en mode
libre, à partir du premier message qu'il lit après son propre dernier. Un joueur est en retard une fois la plus
ancienne attente passée, sauf si une absence couvre ce moment.

## L'archive

`archiveQuiet()`, qu'une application lance selon un horaire, archive chaque scène ouverte dont la dernière activité a
au moins `archiveAfterDays` jours. Le meneur archive aussi une scène avec `archive()`. Une scène archivée garde son fil
et ne prend ni message ni modification. `reopen()` la reprend : le tour repart de ce moment avec le participant chez qui
il était resté, et la tranquillité se compte à partir de ce moment.
