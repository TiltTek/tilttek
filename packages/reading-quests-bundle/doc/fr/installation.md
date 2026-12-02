<!-- phil-dev source-sha256=804dcfdb550473d82076a98de2c083de20abf86de55c3de24aec45c3a366832b -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent, Symfony 8.2, Doctrine DBAL 4.6.
- `tilttek/activity-bundle`, dont le journal reçoit les activités de lecture, et `tilttek/reading-quests`, qui
  transforme une position en ces activités.
- `phil/reading-progress`, qui mesure jusqu'où un lecteur est allé dans un document.
- `psr/clock` et `psr/event-dispatcher` ; FrameworkBundle fournit les deux.
- Facultatifs : `doctrine/orm` pour l'écouteur de schéma, `phil/privacy-bundle` pour l'export et l'effacement d'un
  lecteur.

## Activer le bundle

```sh
composer require tilttek/reading-quests-bundle
```

```php
// config/bundles.php
return [
    // …
    Tilttek\ActivityBundle\TilttekActivityBundle::class => ['all' => true],
    Tilttek\ReadingQuestsBundle\TilttekReadingQuestsBundle::class => ['all' => true],
];
```

## Les verbes du journal

Les activités de lecture sont `book.started`, `book.read` et `book.finished`. Quand `tilttek_activity.verbs` liste les
verbes que l'application consigne, ajoutez-y leur motif, sinon le journal les refuse :

```yaml
tilttek_activity:
    verbs: ['news.commented', 'book.*']
```

Une liste vide laisse passer tous les verbes, et n'exige rien.

## La migration

Laissez Doctrine écrire la migration des tables :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

Sans l'ORM, créez les tables à partir de `ReadingTables::tables()` dans une migration de votre cru : elle les donne
pour la plateforme de la connexion, comme le décrit [Les lectures en base de données](database.md).

## Les livres

Chaque document qu'un lecteur ouvre est un livre de l'étagère, trouvé par l'identifiant de son `Document`. Listez-les
dans la configuration, gardez-les dans une table, ou nommez le catalogue de l'application
([Configuration](configuration.md#létagère)). Une position dans un document que l'étagère ne contient pas lève
`UnknownBook` et n'enregistre rien.
