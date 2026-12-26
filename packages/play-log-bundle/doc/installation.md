# Installation

```sh
composer require tilttek/play-log-bundle
```

The package requires PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later with its bundle. The
application has a session, the CSRF protection, the forms, the validator, the translator and Twig of Symfony enabled.

## The bundle and the routes

Symfony Flex registers the bundle and copies its two configuration files. Without it:

```php
// config/bundles.php
Tilttek\PlayLogBundle\TilttekPlayLogBundle::class => ['all' => true],
```

```yaml
# config/routes/tilttek_play_log.yaml
tilttek_play_log:
    resource: '@TilttekPlayLogBundle/config/routes.php'
    prefix: /plays
```

## The components

The pages are built of the recipes `button`, `badge` and `alert` of the kit `phil/ux-kit-bundle`, installed in the
application through the Symfony UX Toolkit:

```sh
composer require symfony/ux-toolkit symfony/ux-twig-component
```

```sh
php bin/console ux:install button badge alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Another kit with components of the same names works as well.

## The tables

The entities are mapped by the bundle itself: the migrations of the application find them.

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## The services the application gives

| Service | Why |
|---|---|
| `Tilttek\GameCatalog\Contract\CatalogStore`, or `Tilttek\GameCatalog\Catalog` | The games. The container does not compile without one of them. |
| `Tilttek\PlayLogBundle\Application\Contract\PlayerAccess` | Who the viewer is, and which groups they play in. Every page is refused without it. |
| `Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory` | The names of the members, and whom a member may seat. Without it, the other players are guests. |
| `Tilttek\PlayLogBundle\Application\Contract\GameIndex` | The search of the games by title. Without it, a game is found by its identifier. |

The [extension points](extension-points.md) show them, and the [configuration](configuration.md) names them.

## Optional packages

| Package | What it adds |
|---|---|
| `phil/privacy-bundle` | The export and the erasure of what is kept of a member. |

The pages work without JavaScript.
