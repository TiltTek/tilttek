# Installation

```sh
composer require tilttek/game-shelf-bundle
```

The package requires PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later with its bundle. The
application has a session, the CSRF protection, the forms, the validator, the translator and Twig of Symfony enabled.

## The bundle and the routes

Symfony Flex registers the bundle and copies its two configuration files. Without it:

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GameShelfBundle\TilttekGameShelfBundle::class => ['all' => true],
```

```yaml
# config/routes/tilttek_game_shelf.yaml
tilttek_game_shelf:
    resource: '@TilttekGameShelfBundle/config/routes.php'
    prefix: /game-shelf
```

A visitor reads a shelf shown to anyone only when the firewall of the application lets them reach `/game-shelf/member/`.

The container does not build without the catalogue of games: with Symfony Flex, `composer require` ends on the error of
`cache:clear`, which names `Tilttek\GameCatalog\Catalog`. Set `catalog_store` in
`config/packages/tilttek_game_shelf.yaml` first, or define that service, then run `composer install` again.

## The recipes of the kit

The pages are drawn with the recipes `alert`, `badge` and `button` of the PHIL UX kit, `phil/ux-kit-bundle`, which the
Symfony UX Toolkit copies into the application:

```sh
composer require --dev symfony/ux-toolkit
```

```sh
for recipe in alert badge button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

They are found under the components subdirectory of the `ux_toolkit` configuration; where the Toolkit is not enabled, as
in production, repeat it in `phil_ux_kit.components.subdirectory`. The kit warns of a recipe that is missing when the
container is built. Their look comes from the stylesheet of the kit, which the layout of the application loads: its
[installation guide][kit] says how.

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/installation.md

## The tables

The entities are mapped by the bundle itself: the migrations of the application find them.

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## The services the application gives

| Service | Why |
|---|---|
| `Tilttek\GameCatalog\Contract\CatalogStore`, or `Tilttek\GameCatalog\Catalog` | The games. The container does not compile without one of them, and a collection file is imported with the first only. |
| `Tilttek\GameShelfBundle\Application\Contract\ShelfAccess` | Who the viewer is, and whose shelf they may open. Every page is refused without it. |
| `Tilttek\GameShelfBundle\Application\Contract\MemberDirectory` | The names of the members. Without it, no member is named. |
| `Tilttek\GameShelfBundle\Application\Contract\GameIndex` | The search of the games by title. Without it, a game is found by its identifier. |

The [extension points](extension-points.md) show the services, and the [configuration](configuration.md) names them.

## Optional packages

| Package | What it adds |
|---|---|
| `phil/privacy-bundle` | The export and the erasure of the shelf of a member. |
| `tilttek/game-night-bundle` | The game nights, whose suggestions read the games the members agreed to show there. |

The pages work without JavaScript.
