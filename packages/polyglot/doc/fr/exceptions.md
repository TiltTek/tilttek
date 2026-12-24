<!-- phil-dev source-sha256=fd8a9cd5d9f249e9a4f5a4a5da6a90c3dde95e078e5e94d7e185142a8e92c899 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PolyglotExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidLanguage` | Un identifiant, un nom ou une graine est vide, dépasse 255 octets ou n'est pas en UTF-8 ; une maîtrise sort de 0 à 100 ; un contenu ou une formulation originale dépasse 65 536 octets ou n'est pas en UTF-8 ; une translittération part d'une séquence vide ; un message écrit n'a pas d'écriture ; une traduction n'est pas reçue de la même façon que son message ; un glyphe n'est pas un seul caractère. Étend `InvalidArgumentException`. | `A proficiency is 0 to 100, not 120.` |
