<!-- phil-dev source-sha256=c08a96df2a5ea05b14ec7760372638f4dc26b6ad84d07a076622d5a8b12923c1 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\SoundboardExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidSound` | Une clé, un nom, une source, une durée, une taille, un émoji, un volume, un intervalle, un fondu, une limite ou un tronçon sort de sa forme ou de ses bornes ; une planche, une ambiance ou une liste de lecture en garde trop ; une planche garde une clé deux fois ou pas du tout. Étend `InvalidArgumentException`. | `The sound "roar" lasts 6000 milliseconds, more than the 5200 allowed.` |
| `Exception\PlayRefused` | Un joueur demande un son d'une planche qui ne le laisse pas faire. Étend `RuntimeException`. | `The board does not let "eve" play "roar".` |

Un texte donné par l'appelant est cité dans le message et coupé à 40 octets.
