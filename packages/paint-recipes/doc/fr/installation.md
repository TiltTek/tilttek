<!-- phil-dev source-sha256=bbfa92c7ab15f111a874f5e8df3d6d30fbae9a7e803665cd58aee7535bfcf2a8 -->
# Installation

```sh
composer require tilttek/paint-recipes
```

Le paquet demande PHP 8.5 ou une version plus récente avec `ext-mbstring`, et `symfony/polyfill-intl-normalizer`, qui
compose les lettres accentuées quand `ext-intl` manque ; avec l'extension, c'est plus rapide.

```php
use Tilttek\PaintRecipes\PaintRecipes;

$recipes = new PaintRecipes($store); // your Contract\RecipeStoreInterface
```
