<!-- phil-dev source-sha256=6be2822f835cfd44b3913ef363e458f898d34c65dbf000a4bb8e11faaaeecf19 -->
# Installation

```sh
composer require tilttek/paint-recipes
```

Le paquet demande PHP 8.5 ou une version plus récente avec `ext-mbstring`, et aucun autre paquet.

```php
use Tilttek\PaintRecipes\PaintRecipes;

$recipes = new PaintRecipes($store); // your Contract\RecipeStoreInterface
```
