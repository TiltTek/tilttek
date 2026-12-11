<!-- phil-dev source-sha256=3958a1a033e1fb383e9154c1c4e915727aa12b22066273593241fa5b2fe7f3b0 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\MinisExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidMiniature` | Un identifiant sort de la forme de tilttek/player-knowledge ; un nom, une provenance, un emplacement ou un crédit est trop long, vide ou contient un caractère de contrôle ; les figurines, les recettes ou une révision sortent de leur plage ; les recettes en nomment une deux fois ; une clé d'un `Progress` n'est pas une étape, ou un compte est négatif ; la somme des figurines à chaque étape n'est pas celle de l'entrée ; aucune figurine ne passe, ou elles restent à leur étape ; une entrée est ajoutée sans être neuve ; une collection compte 10 000 entrées, ou une entrée 50 photos. Étend `InvalidArgumentException`. | `A miniature has 50 photos at most.` |
| `Exception\MinisConflict` | Un identifiant est pris ; il reste moins de figurines à une étape que celles qui passent ; une entrée a d'abord été enregistrée par un autre. Étend `DomainException`. | `Only 3 models stand at the stage "unassembled".` |
| `Exception\NotAllowed` | Un membre change une entrée partagée qui n'est pas la sienne, ou lit l'historique d'un autre. Étend `DomainException`. | `Only the owner changes a miniature.` |
| `Exception\MiniatureNotFound` | Aucune entrée n'a l'identifiant, ou le membre ne peut pas la voir. Étend `DomainException`. | `No miniature "box-1".` |
| `Exception\PhotoNotFound` | Aucune photo n'a l'identifiant, ou le membre ne peut pas voir son entrée. Étend `DomainException`. | `No photo "photo-1".` |
