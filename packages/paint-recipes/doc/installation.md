# Installation

```sh
composer require tilttek/paint-recipes
```

The package needs PHP 8.5 or later with `ext-mbstring`, and no other package.

```php
use Tilttek\PaintRecipes\PaintRecipes;

$recipes = new PaintRecipes($store); // your Contract\RecipeStoreInterface
```
