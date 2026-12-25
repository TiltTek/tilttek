# tilttek/paint-recipes

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/paint-recipes/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/paint-recipes)

**Miniature painting recipes: the steps, the paints, the photos, and what the shelf lacks.**

tilttek/paint-recipes is a plain PHP library. A member writes how they paint a part of a model, step by step, shares
it, adapts the recipes others share, and keeps the paints they own to see what a recipe still needs.

- **Typed steps**: primer, base coat, wash, drybrush, layer, highlight, glaze, varnish; each step lays a paint,
  or a mix with the part of each paint, says what to do, on several lines if need be, and, when it matters, with which
  tool.
- **Paints as sold**: a paint is its maker, its range and its name, whatever the case of their letters and however their
  accents were typed, with a swatch if the member gives one. No catalogue is shipped, and no paint stands for another
  because it looks alike: the alternatives of a step are the ones its author vouches for.
- **Credited photos**: a photo of a step, kept where the application stores it, with whose work it shows and a text
  alternative for whoever cannot see it.
- **Shared and adapted**: a recipe is its author's own until shared; another member adapts it into a private copy of
  theirs that keeps the link and the credit of the original, without its photos. The credit stays when the original
  is removed; an author who leaves chooses whether it does, or becomes anonymous.
- **What the shelf lacks**: a member keeps the paints they own; `missing()` gives the paints of a recipe they lack, a
  step counting as covered by its paint, its whole mix or one of its alternatives.
- **What to buy again**: a member marks a pot almost empty, and `toBuyAgain()` lists them.
- **A pot renamed**: when a maker renames its brand, the member declares that the two names are the same pot, and
  the paint they own is no longer missing.
- **Bounded and checked**: 1,000 recipes per author, 50 steps per recipe, 5 alternatives per step, 5 paints per
  mix, 2,000 paints per shelf and 2,000 pairs of names per member; a store that saves a recipe over the revision it
  read; fuzzed.

## Status

| Part | State |
|---|---|
| `Technique`, `Paint`, `Mix`, `Part`, `SamePot`, `Photo`, `Step`, `Origin`, `Recipe`: the values | Implemented and tested |
| `PaintRecipes`: writing, revising, sharing, adapting, the credit, the shelf, what it lacks and what to buy again | Implemented and tested, fuzzed |
| `Store\InMemoryRecipeStore`: the store of the tests | Implemented and tested |
| The bundle, a package of its own: a Doctrine store, the recipes on screen, the photos uploaded | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [The recipes](doc/recipes.md) | Paints, steps, photos, sharing, adapting and the shelf. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz target. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/paint-recipes
```

```php
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\PaintRecipes;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\Step;
use Tilttek\PaintRecipes\Technique;

$recipes = new PaintRecipes($store);
$bone = new Paint('Maker', 'Base', 'Bone White', '#E8DCC0');
$sepia = new Paint('Maker', 'Wash', 'Sepia');

$recipes->write(new Recipe('bone', 'member-ana', 'Old bone', [
    new Step(Technique::BaseCoat, $bone, 'Two thin coats over the whole skeleton.'),
    new Step(Technique::Wash, $sepia, 'Into the recesses, then let it dry.'),
], shared: true));

$recipes->adapt('bone', 'bob-bone', 'member-bob');
$recipes->addPaint('member-bob', $bone);
$recipes->missing('bob-bone', 'member-bob'); // [$sepia]
```

## Requirements

PHP 8.5 or later with `ext-mbstring`, and `symfony/polyfill-intl-normalizer`, which stands in for `ext-intl` when it is
missing.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
