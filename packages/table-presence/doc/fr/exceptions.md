<!-- phil-dev source-sha256=a04cb8360dcbc7fd753a778c13ea9a42daf6aa22bcfbadf1d02108ce3adbdbd6 -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\PresenceException` : attrapez-la pour les attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidPresence` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, trop peu ou trop de membres, un membre ou une connexion en double, trop de connexions, un retour prévu sans pause, des minutes de pause hors de leurs bornes, une étiquette, une version négative, une politique hors de ses bornes. |
| `Exception\PresenceRefused` | `DomainException` | Un changement non permis sur la table dans son état : la table est fermée, un membre est admis deux fois, le dernier membre est retiré, un identifiant est pris. |
| `Exception\PresenceNotFound` | `RuntimeException` | Aucune table n'a l'identifiant, ou la table n'a pas ce membre — un observateur qui n'est pas membre inclus. |
| `Exception\PresenceConflict` | `RuntimeException` | La table a changé depuis sa lecture : le changement n'est pas gardé et se refait sur ce qu'on relit ; un battement attend simplement le suivant. |
