<!-- phil-dev source-sha256=83c7254d4d2cc8bc35aa21d1ab15d9c8ee0b60769a8c9c0c6d740130e0025f57 -->
# Exceptions

Toutes les exceptions de la bibliothèque implémentent `Exception\PredictionsException` : attrapez celle-ci pour les
attraper toutes.

| Exception | Levée quand | Message |
|---|---|---|
| `QuestionClosed` | Une prédiction arrive une fois la question close, une annulation une fois qu'elle est résolue, une résolution une fois qu'elle est annulée ou résolue autrement, un règlement avant qu'elle soit résolue | `The question "…" takes no more predictions.`, `The question "…" is resolved: it can no longer be cancelled or resolved otherwise.`, `The question "…" is cancelled: it can no longer be resolved.`, `The question "…" is not resolved yet: there is nothing to settle.` |
| `DeadlineNotReached` | Les comptes d'une question sont demandés avant son échéance | `The question "…" shows its counts only from its deadline.` |
| `UnknownQuestion` | Aucune question n'est posée sous la clé | `No question is asked under the key "…".` |
| `InvalidPrediction` | Une clé, un résultat, un choix, des points, un réglage ou une lecture hors limites ; un choix qui ne convient pas à sa question ; une question reposée différemment ou qui se clôt dans le passé | Ce qui est hors limites, et la limite |

`QuestionClosed`, `DeadlineNotReached` et `UnknownQuestion` étendent `DomainException` ; `InvalidPrediction` étend
`InvalidArgumentException`.

Les exceptions de `tilttek/points` parviennent telles quelles à l'appelant : `MovementConflict` quand la clé d'une
prédiction est écrite dans le grand livre pour d'autres points.
