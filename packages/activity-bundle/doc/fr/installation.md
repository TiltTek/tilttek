<!-- phil-dev source-sha256=567cf1ae7f29f78ddd19aa08edb58f8d76abbdc083b2d3fe426786fcda78543d -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent, Symfony 8.2.2 (Config et DependencyInjection), Doctrine DBAL 4.6.
- `tilttek/activity`, `phil/resource`, `symfony/lock` et `psr/clock`, exigés.
- Un service `lock.factory`, qu'enregistre FrameworkBundle dès que `symfony/lock` est installé. Avec plusieurs serveurs,
  donnez à `framework.lock` un magasin qu'ils partagent ([Projections](projections.md#une-exécution-à-la-fois)).
- Un service `clock`, qu'enregistre FrameworkBundle.
- Facultatifs : `doctrine/orm` et DoctrineBundle pour les tables dans les migrations, `symfony/console` pour les
  commandes, `phil/privacy-bundle` pour l'export et l'effacement d'un membre.

## Activer le bundle

```php
// config/bundles.php
return [
    // ...
    Tilttek\ActivityBundle\TilttekActivityBundle::class => ['all' => true],
];
```

Sans configuration, le journal est gardé sur la connexion DBAL `default`, tous les verbes sont acceptés, et les
projections suivent le journal à mesure qu'il s'écrit.

## La migration

Quand l'ORM est installé, le bundle ajoute ses deux tables au schéma que génère l'ORM pour la connexion du journal :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

Sans l'ORM, créez les tables à partir de `ActivityTables::configure()` dans l'outil de migration de l'application :

```php
foreach ($platform->getCreateTablesSQL(ActivityTables::configure(new Schema())->getTables()) as $sql) {
    $connection->executeStatement($sql);
}
```
