<!-- phil-dev source-sha256=2268cc4f4423ff769d97d3dbf68bd4db02dd7289dddf2064e47a52e5ac870e6a -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PlayerHandbookExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidHandbook` | Un identifiant sort de la forme de tilttek/player-knowledge ; un titre, un texte, une source, une licence ou une note est trop long, vide, ou contient un caractère de contrôle ou bidirectionnel ; un public ne nomme aucun joueur ou plus de 100 ; une édition n'a aucune section ou plus de 200, deux de même clé, ou un numéro au-delà de 10 000 ; une édition est datée d'avant celle en vigueur. Hérite d'`InvalidArgumentException`. | `The sections of an edition is between 1 and 200.` |
| `Exception\HandbookConflict` | Une édition est identique à celle en vigueur ; une autre édition a été publiée depuis celle lue. Hérite de `DomainException`. | `Nothing changed since edition 3.` |
| `Exception\HandbookNotFound` | La campagne n'a publié aucun manuel, aucune édition n'a ce numéro, ou le joueur ne lit aucune section de cette clé, cachée ou absente sans distinction. Hérite de `DomainException`. | `The handbook of the campaign "campaign-1" has no edition 4.` |
