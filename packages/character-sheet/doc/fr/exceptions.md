<!-- phil-dev source-sha256=2fcc94fec48c3b61e69d0c79b0de3de3d7788dcb713583060f23d9d810761c5a -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\CharacterSheetException` : attrapez-la pour les attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidSheet` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, un nom, une clé, un attribut, un niveau, un objet ou ses bonus, trop d'objets, de campagnes ou de champs, la valeur d'un champ, des charges à la fois, un ajustement, des règles d'un autre système, des règles hors de leurs bornes, une réserve qui n'est pas une valeur dérivée, deux règles d'un même système. |
| `Exception\InvalidFormula` | `InvalidArgumentException` | Une formule qui ne peut pas être lue, qui dépasse ses bornes, qui lit un nom que les règles ne tiennent pas ou qui est en boucle avec d'autres ; ou une formule qui ne peut pas être calculée : un nom sans valeur, une division par zéro, une valeur hors de ses bornes, `clamp` dont les bornes sont à l'envers. |
| `Exception\SheetRefused` | `DomainException` | Un changement que la feuille telle qu'elle est n'autorise pas : un attribut manquant ou qui n'est pas du système, une valeur hors de ses bornes, un niveau au-delà des règles, un objet inconnu, une valeur qui n'est pas une réserve, plus de charges qu'il n'en reste, une campagne jointe deux fois ou non jointe, une valeur que la feuille calculée ne tient pas. |
| `Exception\SheetNotFound` | `RuntimeException` | Aucune feuille n'a l'identifiant, ou aucune règle n'est connue pour son système. |
| `Exception\SheetConflict` | `RuntimeException` | La feuille a changé depuis sa lecture, ou une nouvelle feuille a l'identifiant d'une feuille gardée : le changement n'est pas gardé, et il est refait sur ce qu'on relit. |
