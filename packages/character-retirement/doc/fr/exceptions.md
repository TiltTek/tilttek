<!-- phil-dev source-sha256=05663ee6f50312ed8a49e9d8c3ae15753cd3d4ec134ee611c5e8e2e204d5f1ed -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\CharacterRetirementExceptionInterface` : attrapez-la pour les
attraper toutes. Les exceptions de `tilttek/character-sheet` passent telles quelles : `SheetNotFound` quand la fiche
n'existe pas ou que les règles de son système ne sont pas connues, `InvalidFormula` quand une formule de ses règles ne
peut pas être calculée.

| Exception | Étend | Quand |
|---|---|---|
| `Exception\InvalidEnding` | `InvalidArgumentException` | Une valeur est hors de sa forme ou de ses bornes : un identifiant, une cause, une épitaphe, une version, un retour avant la fin, une page de mémorial, une fiche figée ou ses valeurs simples. |
| `Exception\EndingRefused` | `DomainException` | L'appel est bien formé mais non permis : une campagne que la fiche n'a pas rejointe, un personnage déjà terminé ou déjà revenu, un retour avant la fin, une fiche de 50 fins, une campagne de 5 000. |
| `Exception\EndingNotFound` | `RuntimeException` | Aucune fin n'a l'identifiant. |
| `Exception\EndingConflict` | `RuntimeException` | Ce qui est gardé a changé depuis sa lecture : une fin à une autre version, une nouvelle fin d'un identifiant gardé, un personnage terminé par une autre requête. L'appel est refait sur ce qui est lu de nouveau. |
