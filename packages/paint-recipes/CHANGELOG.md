# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/paint-recipes` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `Technique`: the eight techniques of a step, from the primer to the varnish, layering included.
- `Paint`: a paint as sold, its maker, range and name, with a swatch, the same whatever the
  case of its letters, accented or not; no catalogue, no equivalence between makers.
- Every text but the location of a photo is kept in the composed form of Unicode (NFC): "é" typed as one character or as
  two gives one paint, on the shelf as in a recipe. It asks for `symfony/polyfill-intl-normalizer`; `ext-intl` is
  suggested.
- `Photo`: a photo of a step, where the application keeps it, who took it and its text alternative.
- `Mix` and `Part`: two to five paints mixed for a step, with the part of each.
- `Step`: a technique, a paint or a mix, what to do on one line or several, a tool, the alternatives its author vouches
  for, and a photo.
- `Origin` and `Recipe`: a recipe, its steps in order, whether shared, and the recipe it was adapted from.
- `PaintRecipes`: write, revise over the revision read, share and remove recipes, their author only; adapt a recipe
  into a private copy that keeps its origin; read recipes and adaptations as the author or another member may; keep
  the paints of a shelf and list the paints a recipe lacks, those of a mix included.
- `PaintRecipes::markLow()`, `lowPaints()` and `toBuyAgain()`: the paints of the shelf almost empty, and the list to buy
  again.
- `SamePot`, `PaintRecipes::declareSamePot()`, `forgetSamePot()` and `samePots()`: two names a member declares to be the
  same pot, as when a maker renames its brand; for that member only.
- `PaintRecipes::anonymizeCredit()`, `Origin::anonymous()` and `isAnonymous()`: an author who leaves chooses whether the
  recipes adapted from theirs still name them.
- `Contract\RecipeStoreInterface`, which saves a recipe only over the revision it was read at, and
  `Store\InMemoryRecipeStore`.
- `Exception\PaintRecipesExceptionInterface`, `Exception\InvalidRecipe`, `Exception\RecipeConflict`,
  `Exception\NotAllowed` and `Exception\RecipeNotFound`.
- A fuzz target, `recipes`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
