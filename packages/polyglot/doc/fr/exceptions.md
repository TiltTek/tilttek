<!-- phil-dev source-sha256=82453c53bae8ed6eeae5f38b5e09bd59946b63d7a24ee3ce7774d15baace8cf8 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PolyglotExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidLanguage` | Un identifiant, un nom, une graine ou un mot connu est vide, dépasse 255 octets ou n'est pas en UTF-8 ; une maîtrise sort de 0 à 100 ; la part d'une langue parente sort de 1 à 100, ou une langue est parente d'elle-même ; un message a plus de 64 mots connus ; un contenu ou une formulation originale dépasse 65 536 octets ou n'est pas en UTF-8 ; une translittération part d'une séquence vide ; un message écrit n'a pas d'écriture ; une traduction n'est pas reçue de la même façon que son message ; un glyphe n'est pas un seul caractère. Étend `InvalidArgumentException`. | `A proficiency is 0 to 100, not 120.` |
