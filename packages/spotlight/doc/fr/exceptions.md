<!-- phil-dev source-sha256=1ab30e855dbf25b6d1a5219d5a5b544cf284b2bc769d74f7077131848f115c26 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\SpotlightException` : attrapez-la pour les attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidSpotlight` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, trop peu ou trop de joueurs, un joueur en double, un détenteur ou un joueur en attente absent de la table, un compte sous zéro, une politique d'équité hors de ses bornes. |
| `Exception\SpotlightRefused` | `DomainException` | Un changement non permis sur la table dans son état : la table est fermée, un joueur se joint deux fois, le dernier joueur part, un identifiant est pris. |
| `Exception\SpotlightNotFound` | `RuntimeException` | Aucune table n'a l'identifiant, ou la table n'a pas ce joueur. |
| `Exception\SpotlightConflict` | `RuntimeException` | La table a changé depuis sa lecture : le changement n'est pas gardé, et se refait sur ce qu'on lit de nouveau. |
