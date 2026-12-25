# Exceptions

Every exception of the library implements `Exception\PaintRecipesExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidRecipe` | An identifier is out of the shape of tilttek/player-knowledge; a name, a subject, an instruction, a tool, a location, a credit or a description is too long, blank or has a control character, line breaks aside in an instruction; a colour is not `#` and six hexadecimal digits; the steps, the alternatives or a revision are out of their range; a step names a paint or a mix twice; a mix has fewer than 2 paints or more than 5, names one twice, or gives one a part out of 1 to 100; the two names of a pot are already one paint; a paint marked almost empty is not on the shelf; a recipe names itself as its origin; an origin names a recipe without its author, or the reverse; a recipe is written not new, or with an origin; an author has 1,000 recipes, a shelf 2,000 paints, or a member 2,000 pairs of names. Extends `InvalidArgumentException`. | `A shelf holds 2000 paints at most.` |
| `Exception\RecipeConflict` | An identifier is taken; a recipe was saved by another writer first. Extends `DomainException`. | `A recipe "bone" already exists.` |
| `Exception\NotAllowed` | A member revises, shares or removes a shared recipe that is not theirs. Extends `DomainException`. | `Only the author changes a recipe.` |
| `Exception\RecipeNotFound` | No recipe has the identifier, or the member may not see it. Extends `DomainException`. | `No recipe "bone".` |
