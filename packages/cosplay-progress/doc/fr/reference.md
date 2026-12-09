<!-- phil-dev source-sha256=287b0360d135d615648067d7b4350b0565a32fbac89c739852ddab353b4f9016 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Project` | Le journal d'un costume : `start()`, `restore()`, les changements de ses étapes, `spend()`, `useFrom()`, `finish()`, `progress()`, `remaining()`, `daysLeft()`, `isLate()`, `isVisibleTo()`, `timeline()`, `buildPhotos()`. |
| `Step` | Une étape : son titre, son état, ses instants, ses notes et ses photos ; `of()`, `restore()`, `start()`, `complete()`, `reopen()`. |
| `StepStatus` | Prévue, en cours, faite. |
| `Photo` | Une photo d'une étape : l'envoi, l'instant de la prise, une légende. |
| `Visibility` | Privé, amis, public. |
| `Progress` | Les étapes faites, en cours et en tout ; `percent()`, `isComplete()`. |
| `Budget` | La devise d'un projet et le montant prévu, ou aucun. |
| `Expense` | De l'argent dépensé : le libellé, le montant, l'instant, l'étape. |
| `Stash` | Les matériaux d'un auteur : `material()`, `add()`, `restock()`, `take()`. |
| `Material` | Un matériau : son nom, son unité, la quantité qui reste. |
| `MaterialUse` | Des matériaux mis dans une étape : le matériau, l'étape, la quantité. |
| `Target` | La convention pour laquelle un costume doit être prêt, son échéance ; `daysLeft()`. |
| `ProgressCodec` | Les formes stockées d'un projet et d'une réserve. |
| `Exception\CosplayProgressExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidCosplayProgress` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\ProgressRefused` | Un changement que le projet ou la réserve ne prend pas maintenant. |
| `Exception\UnknownItem` | Une étape ou un matériau inconnu. |
