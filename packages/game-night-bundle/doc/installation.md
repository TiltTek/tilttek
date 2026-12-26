# Installation

```sh
composer require tilttek/game-night-bundle
```

The package requires PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later with its bundle. The
application has a session, the CSRF protection, the forms, the validator, the translator and Twig of Symfony enabled.

## The bundle and the routes

Symfony Flex registers the bundle and copies its two configuration files. Without it:

```php
// config/bundles.php
Tilttek\GameNightBundle\TilttekGameNightBundle::class => ['all' => true],
```

```yaml
# config/routes/tilttek_game_night.yaml
tilttek_game_night:
    resource: '@TilttekGameNightBundle/config/routes.php'
    prefix: /game-nights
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
| `Tilttek\GameNightBundle\Application\Contract\NightAccess` | Who the viewer is, and who plans nights. Every page is refused without it. |
| `Tilttek\GameNightBundle\Application\Contract\MemberDirectory` | The names of the members, and who may host. Without it, no member is named. |
| `Tilttek\GameNightBundle\Application\Contract\GameIndex` | The search of the games by title. Without it, a game is found by its identifier. |

The venues are written in the configuration, or given by a `VenueDirectory`: a night is planned in one of them. The
[extension points](extension-points.md) show the services, and the [configuration](configuration.md) names them.

## Optional packages

| Package | What it adds |
|---|---|
| `phil/privacy-bundle` | The export and the erasure of what is kept of a member. |
| `tilttek/game-shelf` | The games the members can bring, through an adapter of the application. |
| `tilttek/play-log` | The games played at a night, through an adapter of the application. |

The pages work without JavaScript.
