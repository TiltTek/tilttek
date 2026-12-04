<!-- phil-dev source-sha256=c95f509c9102c57281dee33cf434f741def61316f214d2cdbb8cbd072c3d4221 -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\FlashcardsExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidFlashcard` | `InvalidArgumentException` | Une carte, un paquet ou une source de cartes est hors de sa forme ou de ses bornes : un mauvais identifiant, une mauvaise clé ou page, une face vide, une carte contenue deux fois, plus de 10 000 cartes, une colonne inconnue. |
| `Exception\UnknownFlashcard` | `OutOfBoundsException` | Un paquet ne contient aucune carte de l'identifiant demandé. |
| `Exception\StudyRefused` | `InvalidArgumentException` | Une session ou un élément demandés avec des limites hors bornes, une carte avec deux horaires, trop d'horaires, ou l'horaire d'une autre carte. |

Les exceptions de `phil/spaced-repetition` et de `tilttek/rpg-systems` parviennent telles quelles à l'appelant quand
leurs propres valeurs sont refusées : une durée de révision hors bornes, un texte de `Translations` qui n'est pas en
UTF-8.
