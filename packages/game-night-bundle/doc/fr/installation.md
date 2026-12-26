<!-- phil-dev source-sha256=81e308bb6b7ec3c61806df3a4355ddc300b01219d2f7e55714502680e01cf72b -->
# Installation

```sh
composer require tilttek/game-night-bundle
```

Le paquet demande PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8
ou une version plus récente avec son bundle. L'application a une session, la protection CSRF, les formulaires, le
validateur, le traducteur et Twig de Symfony activés.

## Le bundle et les routes

Symfony Flex enregistre le bundle et copie ses deux fichiers de configuration. Sans lui :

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

## Les composants

Les pages sont faites des recettes `button`, `badge` et `alert` du kit `phil/ux-kit-bundle`, installées dans
l'application par la Symfony UX Toolkit :

```sh
composer require symfony/ux-toolkit symfony/ux-twig-component
```

```sh
php bin/console ux:install button badge alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Un autre kit dont les composants portent les mêmes noms convient aussi.

## Les tables

Les entités sont mappées par le bundle lui-même : les migrations de l'application les trouvent.

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Les services que l'application donne

| Service | Pourquoi |
|---|---|
| `Tilttek\GameCatalog\Contract\CatalogStore`, ou `Tilttek\GameCatalog\Catalog` | Les jeux. Le conteneur ne se compile pas sans l'un des deux. |
| `Tilttek\GameNightBundle\Application\Contract\NightAccess` | Qui regarde, et qui prévoit des soirées. Sans lui, toutes les pages sont refusées. |
| `Tilttek\GameNightBundle\Application\Contract\MemberDirectory` | Les noms des membres, et qui peut animer. Sans lui, aucun membre n'est nommé. |
| `Tilttek\GameNightBundle\Application\Contract\GameIndex` | La recherche des jeux par titre. Sans lui, un jeu se trouve par son identifiant. |

Les lieux sont écrits dans la configuration, ou donnés par un `VenueDirectory` : une soirée se prévoit dans l'un d'eux.
Les [points d'extension](extension-points.md) montrent les services, et la [configuration](configuration.md) les nomme.

## Paquets facultatifs

| Paquet | Ce qu'il ajoute |
|---|---|
| `phil/privacy-bundle` | L'exportation et l'effacement de ce qui est gardé d'un membre. |
| `tilttek/game-shelf` | Les jeux que les membres peuvent apporter, par un adaptateur de l'application. |
| `tilttek/play-log` | Les parties jouées à une soirée, par un adaptateur de l'application. |

Les pages fonctionnent sans JavaScript.
