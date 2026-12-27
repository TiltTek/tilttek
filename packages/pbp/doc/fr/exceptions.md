<!-- phil-dev source-sha256=b22d5e924b500328f175a74b7976b389c40a513d88d69432877c4cb023a13e13 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PbpExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidPbp` | Un identifiant sort de la forme de tilttek/player-knowledge ; un titre, un résumé, un nom de personnage, un corps, une raison ou une expression de dés est trop long ou a un caractère de contrôle, ou l'un d'eux qui ne peut être vide l'est ; un rythme, un délai, un nombre ou une place sort de son intervalle ; une absence finit avant de commencer, ou est déclarée une fois finie, ou au-delà des 20 qu'un membre garde à venir ; un message en personnage ne nomme personne, ou un message hors personnage ou un chuchotement nomme un personnage ; un chuchotement ne nomme aucun destinataire, en nomme un deux fois ou nomme son auteur, ou un autre message en nomme un ; un message est modifié avant d'avoir été envoyé ; une scène invite un participant deux fois, ou s'ouvre sans être neuve ; un joueur nomme un personnage non joueur ; la partie refuse les liens et le corps ou le résumé en a un ; une expression de dés ne roule pas ; une partie ou une scène dépasse ses bornes. Hérite de `InvalidArgumentException`. | `The dice expression "2d" does not roll: …` |
| `Exception\PbpConflict` | Un identifiant est pris ; le meneur est assis, ou un membre ou un personnage deux fois ; un joueur part en étant dans une scène ouverte ; un membre n'est pas un joueur de la partie, ou pas dans la scène ; une scène est archivée, ou rouverte en étant ouverte ou avant sa dernière activité ; un message est daté avant la dernière activité de sa scène ; c'est le tour d'un autre joueur, ou de personne ; un message caché ou qui a lancé des dés est modifié, ou une modification écrit un jet ; un message est caché deux fois ; un autre auteur a enregistré la scène d'abord. Hérite de `DomainException`. | `It is not the turn of "member-ben" in the scene "the-inn".` |
| `Exception\NotAllowed` | Le membre n'est pas le meneur, pas dans la scène, pas assis à la partie, ou pas l'auteur du message. Hérite de `DomainException`. | `Only the game master of "night-falls" does this.` |
| `Exception\GameNotFound` | Aucune partie n'a l'identifiant. Hérite de `DomainException`. | `No game "night-falls".` |
| `Exception\SceneNotFound` | Aucune scène n'a l'identifiant. Hérite de `DomainException`. | `No scene "the-inn".` |
| `Exception\PostNotFound` | La scène n'a pas de message à cette place. Hérite de `DomainException`. | `No post 4 in the scene "the-inn".` |
