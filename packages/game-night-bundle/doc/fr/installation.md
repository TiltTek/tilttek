<!-- phil-dev source-sha256=3cfe63fb456c6b70ee96e3a473b49217985b1868330efc94046cd4e0b84163c5 -->
# Installation

```sh
composer require tilttek/game-night-bundle
```

Le paquet demande PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8
ou une version plus récente avec son bundle. L'application a une session, la protection CSRF, les formulaires, le
validateur, le traducteur et Twig de Symfony activés.

## Le bundle et les routes

Symfony Flex enregistre le bundle et celui du kit, et copie les deux fichiers de configuration. Sans lui :

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GameNightBundle\TilttekGameNightBundle::class => ['all' => true],
```

```yaml
# config/routes/tilttek_game_night.yaml
tilttek_game_night:
    resource: '@TilttekGameNightBundle/config/routes.php'
    prefix: /game-nights
```

Le conteneur ne se compile pas sans le catalogue de jeux : avec Symfony Flex, `composer require` se termine sur l'erreur
de `cache:clear`, qui nomme `Tilttek\GameCatalog\Catalog`. Réglez d'abord `catalog_store` dans
`config/packages/tilttek_game_night.yaml`, ou définissez ce service, puis lancez de nouveau `composer install`.

## Les recettes du kit

Les pages sont dessinées avec les recettes `alert`, `badge` et `button` du kit PHIL UX, `phil/ux-kit-bundle`, que le
Symfony UX Toolkit copie dans l'application :

```sh
composer require --dev symfony/ux-toolkit
```

```sh
for recipe in alert badge button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Elles sont cherchées dans le sous-dossier des composants que donne la configuration `ux_toolkit` ; là où le Toolkit
n'est pas activé, comme en production, répétez-le dans `phil_ux_kit.components.subdirectory`. Le kit avertit d'une
recette manquante à la construction du conteneur. Leur apparence vient de la feuille de style du kit, que charge la mise
en page de l'application : son [guide d'installation][kit] dit comment.

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/installation.md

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
