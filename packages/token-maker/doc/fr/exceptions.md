<!-- phil-dev source-sha256=f4134ce96313525381ce0da5e56f002872b648e21f3d9f168543e40052957951 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\TokenMakerExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidToken` | Une couleur, un anneau, des dimensions, un recadrage, un zoom, une disposition, un modèle, une case de la carte ou une forme stockée sort de sa forme ou de ses bornes. Étend `InvalidArgumentException`. | `A ring is 1 to 20 percent of the side of the token, not 50.` |
| `Exception\UnreadableImage` | Une image est vide, plus lourde que 20 Mio, n'est ni un PNG, ni un JPEG, ni un GIF, ni un WebP, dépasse 8 192 pixels de côté ou 16 777 216 pixels, n'est pas l'image du cadrage, ou est abîmée. Étend `RuntimeException`. | `An image is a PNG, a JPEG, a GIF or a WebP.` |

Un refus d'une forme stockée commence par son endroit, `template`, `template.ring` ou `template.images[2]`, puis un
deux-points. Un texte donné par l'appelant est cité dans le message et coupé à 40 octets.
