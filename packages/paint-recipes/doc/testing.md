# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, writes, revises, shares, adapts and removes recipes, reads what a
shelf lacks, and checks what the author and another member may see and do. In the monorepo, Infection holds the
package at 100 % of covered mutants.

## Testing code that uses the recipes

Use `Store\InMemoryRecipeStore`.

## The fuzz target

`tests/Fuzz/recipes.php` takes an action from each group of three bytes of its input — write, revise, share, adapt or
remove a recipe, add, remove or mark a paint, declare or forget two names of a pot, take a name out of the adaptations —
as the author or another member: results or the library's own exception, never another error. A refused change writes
nothing, nobody changes a recipe that is not theirs, another member sees only what is shared, an adaptation leaves the
photos behind and keeps its origin until the author takes their name out, what a recipe lacks is never on the shelf, and
what is to buy again is marked almost empty. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
