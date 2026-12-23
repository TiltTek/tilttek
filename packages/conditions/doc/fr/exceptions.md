<!-- phil-dev source-sha256=120a11b60c59ed02942f5c5e103a6c239de2be1b58722f4b1097a17196d03a54 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\ConditionsException` : attrapez-la pour les attraper toutes.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidCondition` | `InvalidArgumentException` | Une valeur hors de sa forme ou de ses bornes : un identifiant, une valeur manquante, donnée ou trop haute, une durée, un déclin, un modificateur, une définition dont les règles se contredisent, un catalogue avec un identifiant en double, une condition entraînée manquante ou dotée d'une valeur, une immunité manquante, ou une boucle, trop de conditions, de statistiques ou de participants, une avance du temps hors de ses bornes, une durée sur les tours de la source sans source. |
| `Exception\ConditionRefused` | `DomainException` | Un changement que l'état du personnage n'autorise pas : le maximum de conditions, le maximum d'instances d'une condition, une condition contre laquelle le personnage est immunisé, une valeur fixée sur une condition qui n'en a pas ou que le catalogue n'a plus. |
| `Exception\ConditionNotFound` | `RuntimeException` | Le catalogue n'a aucune condition de cet identifiant, ou le personnage n'a aucune instance de ce nom. |
| `Exception\ConditionConflict` | `RuntimeException` | Les conditions du personnage ont changé depuis leur lecture : le changement n'est pas gardé, et il est refait sur ce qu'on relit. |
