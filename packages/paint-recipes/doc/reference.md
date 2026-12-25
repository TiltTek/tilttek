# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Technique` | Primer, base coat, wash, drybrush, layer, highlight, glaze or varnish. |
| `Paint` | A paint as sold: maker, range, name and swatch; `isSameAs()`. |
| `Mix` | Two to five paints mixed for a step: `$parts`, `paints()`, `$key`. |
| `Part` | A paint of a mix and its part, 1 to 100. |
| `SamePot` | Two names a member declares to be the same pot. |
| `Photo` | A photo of a step: where the image is kept, who took it, and what it shows. |
| `Step` | A technique, a paint or a mix and what to do, with a tool, alternatives and a photo: `choices()`, `paints()`, `withoutPhoto()`. |
| `Origin` | The recipe another was adapted from, and its author, or neither: `anonymous()`, `isAnonymous()`. |
| `Recipe` | A recipe, its steps in order, whether shared: `saved()`, `sharedAs()`, `revisedAs()`, `adaptedBy()`, `withAnonymousOrigin()`, `isSeenBy()`. |
| `PaintRecipes` | The service: `write()`, `recipe()`, `recipes()`, `adaptations()`, `revise()`, `share()`, `remove()`, `adapt()`, `anonymizeCredit()`, `addPaint()`, `removePaint()`, `shelf()`, `missing()`, `markLow()`, `lowPaints()`, `toBuyAgain()`, `declareSamePot()`, `forgetSamePot()`, `samePots()`. |
| `Contract\RecipeStoreInterface` | Keeps the recipes, the shelves and the names declared the same pot. |
| `Store\InMemoryRecipeStore` | The store of the tests. |
| `Exception\PaintRecipesExceptionInterface` | Every exception of the library. |
| `Exception\InvalidRecipe` | A value out of its shape or its bounds. |
| `Exception\RecipeConflict` | A change the recipes cannot take. |
| `Exception\NotAllowed` | A member who may not do this. |
| `Exception\RecipeNotFound` | No recipe, or none the member may see. |
