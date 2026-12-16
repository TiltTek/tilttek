<!-- phil-dev source-sha256=e8e024ad94e07ae75c3646b5c3f8beccf2ee8536ffe14a84a674e033aa5d9cd3 -->
# Exceptions

Toute exception de la bibliothèque implémente `Exception\HomebrewException` : attrapez-la pour les attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidHomebrew` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, un titre, un résumé, une étiquette, une règle, une variante, un numéro de version, une filiation ou une liste d'appuis trop longue, une page de recherche, un document de brouillon hors de son format. Quand `tilttek/table-rules` refuse le contenu d'un brouillon, son exception est la précédente. |
| `Exception\HomebrewRefused` | `DomainException` | Un changement non permis dans l'état de la création maison ou de la table : une publication par quelqu'un d'autre que l'auteur, la dernière version de nouveau, une création retirée, une licence qui interdit le remix, le nombre maximal de versions, de mentions d'origine, d'appuis ou d'abonnements, un auteur qui appuie sa propre création, une version que la table détient déjà, un autre système de jeu, une règle de la table que l'abonnement n'a pas apportée sous l'identifiant d'une règle qu'apporte la version, une table laissée sans règles. |
| `Exception\HomebrewNotFound` | `RuntimeException` | Aucune création maison n'a cet identifiant, la création n'a pas de version de ce numéro, ou la table ne suit pas la création. |
| `Exception\HomebrewConflict` | `RuntimeException` | La création maison ou l'abonnement a changé depuis sa lecture : le changement n'est pas gardé, et se refait sur ce qu'on relit. |

`Adoption` écrit les règles d'une table par `TableRules` : ce que ce service refuse — trop de règles, une variante que le
système de jeu n'offre pas, un livre de règles changé entre-temps — passe comme une exception de `tilttek/table-rules`,
sous sa `TableRulesException`, et l'abonnement n'est pas gardé.
