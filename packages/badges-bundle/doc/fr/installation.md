<!-- phil-dev source-sha256=7ee717cf68769e1e22eb47ee941ecc2a63925e2aeaacb2b8ad6d9614889a52e0 -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent.
- Symfony 8.2 : DependencyInjection et Config.
- Doctrine DBAL 4, par DoctrineBundle, pour les stockages.
- Un répartiteur d'événements PSR-14 — celui de Symfony — pour les événements.
- `tilttek/badges` et `phil/resource`.
- `tilttek/activity-bundle`, pour attribuer des badges à partir de l'activité des membres.

Facultatifs : l'ORM (les tables rejoignent le schéma généré), la Console (les commandes), TwigBundle (les fonctions et
les gabarits), `phil/open-badges-bundle` (les attestations), le composant Translation (les attestations traduites), le
composant Uid (les identifiants des attestations), `phil/privacy-bundle` (export et effacement), et ce que demandent les
[badges remis par code QR](scan-codes.md).

## Activer le bundle

```sh
composer require tilttek/activity-bundle tilttek/badges-bundle
```

```php
// config/bundles.php
return [
    // ...
    Tilttek\ActivityBundle\TilttekActivityBundle::class => ['all' => true],
    Tilttek\BadgesBundle\TilttekBadgesBundle::class => ['all' => true],
];
```

Déclarez ensuite les badges ([Configuration](configuration.md)).

## La migration

Avec l'ORM, les quatre tables rejoignent le schéma qu'il génère pour la connexion configurée :

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Sans l'ORM, créez-les à partir de `BadgesTables::configure($schema, $platform)`.
