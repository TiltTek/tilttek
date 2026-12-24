<!-- phil-dev source-sha256=988d297221357ce43fcea2603d9e7e461cce3aabf9bde4f091ec5a18f881a87f -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\GmTipsExceptionInterface` : attrapez-la pour les attraper
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidTip` | Un identifiant ou une étiquette n'est pas un slug de 64 octets au plus ; un titre ou un auteur est vide, dépasse 255 octets ou n'est pas en UTF-8 ; un conseil est vide, dépasse 4 096 octets ou n'est pas en UTF-8 ; un lien n'est pas une URL http ou https de 2 048 octets au plus ; un conseil n'a pas d'étiquette ; une situation n'a pas d'étiquette ou en a plus de 16 ; une limite sort de 1 à 50. Étend `InvalidArgumentException`. | `A situation has 1 to 16 tags, not 0.` |
| `Exception\UnknownTip` | On demande à `TipBook::get()` un identifiant que le recueil ne contient pas. Étend `OutOfBoundsException`. | `The book holds no tip "three-clues".` |
