<!-- phil-dev source-sha256=74f106f6e956613fcd29aa8579a0b69833e8109557f8d5531b3c7392a9084d4f -->
# Installation

```sh
composer require tilttek/play-log-bundle
```

Le paquet demande PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8
ou une version plus récente avec son bundle. L'application a une session, la protection CSRF, les formulaires, le
validateur, le traducteur et Twig de Symfony activés.

## Le bundle et les routes

Symfony Flex enregistre le bundle et copie ses deux fichiers de configuration. Sans lui :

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
| `Tilttek\PlayLogBundle\Application\Contract\PlayerAccess` | Qui regarde, et dans quels groupes cette personne joue. Sans lui, toutes les pages sont refusées. |
| `Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory` | Les noms des membres, et à qui un membre peut donner une place. Sans lui, les autres joueurs sont des invités. |
| `Tilttek\PlayLogBundle\Application\Contract\GameIndex` | La recherche des jeux par titre. Sans lui, un jeu se trouve par son identifiant. |

Les [points d'extension](extension-points.md) les montrent, et la [configuration](configuration.md) les nomme.

## Paquets facultatifs

| Paquet | Ce qu'il ajoute |
|---|---|
| `phil/privacy-bundle` | L'exportation et l'effacement de ce qui est gardé d'un membre. |

Les pages fonctionnent sans JavaScript.
