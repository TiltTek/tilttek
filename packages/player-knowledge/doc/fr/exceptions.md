<!-- phil-dev source-sha256=d76ba984eab2ba94f0c254ac9aafea475bb81227b3cbcba4e2b487f9407af5f7 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\PlayerKnowledgeExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidKnowledge` | `InvalidArgumentException` | Une valeur sort de sa forme ou de ses bornes : un identifiant, un titre, une version, une clé de connaisseur, aucun connaisseur ou plus de 500, plus de 64 secrets pour une entrée, une révélation partagée avec personne, tout le monde oublié. |
| `Exception\KnowledgeRefused` | `DomainException` | L'appel est bien formé mais n'est pas permis : une campagne de 5 000 secrets, un personnage qui partage ce qu'il ne sait pas ou qui partage avec lui-même, une révélation retirée qui n'a jamais été faite. |
| `Exception\SecretNotFound` | `RuntimeException` | Aucun secret n'a l'identifiant. |
| `Exception\KnowledgeConflict` | `RuntimeException` | Ce qui est gardé a changé depuis la lecture : un secret à une autre version, un nouveau secret dont l'identifiant est déjà gardé, une révélation déjà gardée. L'appel est refait sur ce qui est lu de nouveau. |
