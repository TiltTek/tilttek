# Installation

```sh
composer require tilttek/table-safety-bundle
```

```php
// config/bundles.php
Phil\ContentWarningsBundle\PhilContentWarningsBundle::class => ['all' => true],
Tilttek\TableSafetyBundle\TilttekTableSafetyBundle::class => ['all' => true],
```

The recipe in `recipe/0.1` registers the bundle and copies its configuration and routes; until it is published on a
recipes repository, write them by hand:

```yaml
# config/routes/tilttek_table_safety.yaml
tilttek_table_safety:
    resource: '@TilttekTableSafetyBundle/config/routes.php'
```

## Who takes part in a table

The bundle does not know the application's members nor its tables. Implement `TableAccess` and name the service in the
configuration; without it, every screen is refused.

```php
use Phil\Resource\ResourceReference;
use Tilttek\TableSafetyBundle\Application\Contract\TableAccess;

final readonly class Tables implements TableAccess
{
    public function participant(ResourceReference $table): ?ResourceReference
    {
        // The current member's reference when they take part in the table, else null.
    }

    public function isGameMaster(ResourceReference $table): bool
    {
        // Whether the current member runs the table.
    }
}
```

```yaml
tilttek_table_safety:
    table_access: App\TableSafety\Tables
```

## The sessions of a table

The stars and wishes are given after a session, whose key is in the path. Implement `TableSessions` so that they are
kept only for a session of the table the participant took part in; without it, every session is unknown and the page
answers 404, so that nobody fills the database with sessions that never happened.

```php
use Phil\Resource\ResourceReference;
use Tilttek\TableSafetyBundle\Application\Contract\TableSessions;

final readonly class Sessions implements TableSessions
{
    public function tookPart(ResourceReference $table, string $session, ResourceReference $participant): bool
    {
        // Whether the session is one of the table's, and the participant was at it.
    }
}
```

```yaml
tilttek_table_safety:
    table_sessions: App\TableSafety\Sessions
```

## The tables

With the ORM, `doctrine:migrations:diff` writes the migration of the four tables of [Database](database.md); without it,
create them from `TableSafetyTables::configure($schema, $platform)`.

## The screens

The screens extend the application's layout — `base.html.twig` unless the configuration names another — and fill its
block `body`. They are built of the recipes `Card`, `Badge`, `Button` and `Alert` of a UX Toolkit kit, such as the PHIL
UX kit:

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card badge button alert; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

## The controller

The signals arrive on the other screens without a reload through a Stimulus controller, `tilttek--table-safety--signals`;
the forms work without it. It takes StimulusBundle and AssetMapper:

```sh
composer require symfony/stimulus-bundle symfony/asset-mapper
```

The bundle adds its `assets/src` directory to AssetMapper. Symfony Flex enables the controller in
`assets/controllers.json`; without it, add:

```json
{
    "controllers": {
        "@tilttek/table-safety-bundle": {
            "signals": { "enabled": true, "fetch": "eager" }
        }
    },
    "entrypoints": []
}
```

The layout of the application loads its entry point, with `importmap('app')`, and that entry point starts Stimulus.

## The printable cards as a PDF

The printable cards are a page to print; with `phil/paged-media`, the bundle also writes them as a PDF:

```sh
composer require phil/paged-media
```

## Requirements

PHP 8.5 or later with `ext-intl`, Symfony 8.2.2, Doctrine DBAL 4.6, Twig 3.32.1, with FrameworkBundle's sessions, forms
and CSRF protection. Mercure, the console, the ORM, `phil/paged-media` and `phil/privacy-bundle` are optional.
