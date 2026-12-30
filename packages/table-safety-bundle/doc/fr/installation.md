<!-- phil-dev source-sha256=3809d3b05690abfc0a5944d14e4b3b1c383c2bc60e9b932bfe845a03adc24bd1 -->
# Installation

```sh
composer require tilttek/table-safety-bundle
```

```php
// config/bundles.php
Phil\ContentWarningsBundle\PhilContentWarningsBundle::class => ['all' => true],
Tilttek\TableSafetyBundle\TilttekTableSafetyBundle::class => ['all' => true],
```

La recette de `recipe/0.1` enregistre le bundle et copie sa configuration et ses routes ; tant qu'elle n'est pas
publiée dans un dépôt de recettes, écrivez-les à la main :

```yaml
# config/routes/tilttek_table_safety.yaml
tilttek_table_safety:
    resource: '@TilttekTableSafetyBundle/config/routes.php'
```

## Qui participe à une table

Le bundle ne connaît ni les membres de l'application ni ses tables. Implémentez `TableAccess` et nommez le service dans
la configuration ; sans lui, chaque écran est refusé.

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

## Les séances d'une table

Les étoiles et les souhaits sont donnés après une séance, dont la clé est dans le chemin. Implémentez `TableSessions`
pour qu'ils ne soient gardés que pour une séance de la table à laquelle le participant a pris part ; sans lui, chaque
séance est inconnue et la page répond 404, pour que personne ne remplisse la base de séances qui n'ont jamais eu lieu.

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

## Les tables

Avec l'ORM, `doctrine:migrations:diff` écrit la migration des quatre tables de [Base de données](database.md) ; sans
lui, créez-les à partir de `TableSafetyTables::configure($schema, $platform)`.

## Les écrans

Les écrans étendent la mise en page de l'application — `base.html.twig` à moins que la configuration en nomme une
autre — et remplissent son bloc `body`. Ils sont construits des recettes `Card`, `Badge`, `Button` et `Alert` d'un kit
de UX Toolkit, comme le kit PHIL UX :

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card badge button alert; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

## Le contrôleur

Les signaux arrivent sur les autres écrans sans rechargement par un contrôleur Stimulus,
`tilttek--table-safety--signals` ; les formulaires fonctionnent sans lui. Il demande StimulusBundle et AssetMapper :

```sh
composer require symfony/stimulus-bundle symfony/asset-mapper
```

Le bundle ajoute son dossier `assets/src` à AssetMapper. Symfony Flex active le contrôleur dans
`assets/controllers.json` ; sans lui, ajoutez :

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

La mise en page de l'application charge son point d'entrée, avec `importmap('app')`, et ce point d'entrée démarre
Stimulus.

## Les cartes imprimables en PDF

Les cartes imprimables sont une page à imprimer ; avec `phil/paged-media`, le bundle les écrit aussi en PDF :

```sh
composer require phil/paged-media
```

## Prérequis

PHP 8.5 ou une version plus récente avec `ext-intl`, Symfony 8.2.2, Doctrine DBAL 4.6, Twig 3.32.1, avec les sessions,
les formulaires et la protection CSRF de FrameworkBundle. Mercure, la console, l'ORM, `phil/paged-media` et
`phil/privacy-bundle` sont facultatifs.
