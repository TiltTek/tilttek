<!-- phil-dev source-sha256=5718935cf2a54bce10ce87ab8861adf0ceae662f18dba1846284f2b243cc27c2 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Technique` | Sous-couche, aplat, lavis, brossage à sec, couches successives, éclaircissement, glacis ou vernis. |
| `Paint` | Une peinture telle que vendue : fabricant, gamme, nom et échantillon ; `isSameAs()`. |
| `Mix` | De deux à cinq peintures mélangées pour une étape : `$parts`, `paints()`, `$key`. |
| `Part` | Une peinture d'un mélange et sa part, de 1 à 100. |
| `SamePot` | Deux noms qu'un membre déclare être le même pot. |
| `Photo` | Une photo d'une étape : où l'image est gardée, qui l'a prise, et ce qu'elle montre. |
| `Step` | Une technique, une peinture ou un mélange et quoi faire, avec un outil, des variantes et une photo : `choices()`, `paints()`, `withoutPhoto()`. |
| `Origin` | La recette dont une autre est adaptée, et son auteur, ou ni l'une ni l'autre : `anonymous()`, `isAnonymous()`. |
| `Recipe` | Une recette, ses étapes dans l'ordre, si elle est partagée : `saved()`, `sharedAs()`, `revisedAs()`, `adaptedBy()`, `withAnonymousOrigin()`, `isSeenBy()`. |
| `PaintRecipes` | Le service : `write()`, `recipe()`, `recipes()`, `adaptations()`, `revise()`, `share()`, `remove()`, `adapt()`, `anonymizeCredit()`, `addPaint()`, `removePaint()`, `shelf()`, `missing()`, `markLow()`, `lowPaints()`, `toBuyAgain()`, `declareSamePot()`, `forgetSamePot()`, `samePots()`. |
| `Contract\RecipeStoreInterface` | Garde les recettes, les étagères et les noms déclarés être le même pot. |
| `Store\InMemoryRecipeStore` | Le magasin des tests. |
| `Exception\PaintRecipesExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidRecipe` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\RecipeConflict` | Un changement que les recettes ne peuvent pas prendre. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire ceci. |
| `Exception\RecipeNotFound` | Aucune recette, ou aucune que le membre peut voir. |
