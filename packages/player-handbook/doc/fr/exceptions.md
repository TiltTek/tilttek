<!-- phil-dev source-sha256=18a16f591ef5bf46691951dba721355f71815c2f06c3ab6e02a6156a244e62dd -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PlayerHandbookExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidHandbook` | Un identifiant sort de la forme de tilttek/player-knowledge ; un titre, un texte, une source, une licence ou une note est trop long, vide, ou contient un caractère de contrôle ou bidirectionnel ; un public ne nomme aucun joueur ou plus de 100 ; une édition n'a aucune section ou plus de 200, deux de même clé, ou un numéro au-delà de 10 000 ; une édition est datée d'avant celle en vigueur. Hérite d'`InvalidArgumentException`. | `The sections of an edition is between 1 and 200.` |
| `Exception\HandbookConflict` | Une édition est identique à celle en vigueur ; une autre édition a été publiée depuis celle lue. Hérite de `DomainException`. | `Nothing changed since edition 3.` |
| `Exception\HandbookNotFound` | La campagne n'a publié aucun manuel, ou aucune édition n'a ce numéro. Hérite de `DomainException`. | `The handbook of the campaign "campaign-1" has no edition 4.` |
