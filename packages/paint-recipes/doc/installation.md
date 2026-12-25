# Installation

```sh
composer require tilttek/paint-recipes
```

The package needs PHP 8.5 or later with `ext-mbstring`, and `symfony/polyfill-intl-normalizer`, which composes the
accented letters when `ext-intl` is missing; with the extension, it is faster.

```php
use Tilttek\PaintRecipes\PaintRecipes;

$recipes = new PaintRecipes($store); // your Contract\RecipeStoreInterface
```
