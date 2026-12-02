<!-- phil-dev source-sha256=f17b20a8e56360ca46bb2daa76f320287e660ab49f755929b098636a9a86a035 -->
# Installation

## Prérequis

- PHP 8.5 ou plus récent, Symfony 8.2, Doctrine DBAL 4.6.
- `tilttek/journal`, le journal lui-même, et `tilttek/player-knowledge`, dont les secrets cachent les blocs d'une
  entrée.
- `psr/event-dispatcher` ; FrameworkBundle fournit le répartiteur.
- Facultatif : `doctrine/orm` pour l'écouteur de schéma, `phil/privacy-bundle` pour l'export et l'effacement d'un
  membre.

## Activer le bundle

```sh
composer require tilttek/journal-bundle
```

```php
// config/bundles.php
return [
    // …
    Tilttek\JournalBundle\TilttekJournalBundle::class => ['all' => true],
];
```

Nommez le magasin des secrets des campagnes ([Configuration](configuration.md)), puis laissez Doctrine écrire la
migration des tables :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

Sans l'ORM, créez les tables à partir de `JournalTables::tables()` dans une migration de votre cru : elle les donne pour
la plateforme de la connexion, comme le décrit [Les entrées en base de données](database.md).

## Les secrets des campagnes

`Journal` lit chaque bloc pour un lecteur par `Tilttek\PlayerKnowledge\Knowledge`. Nommez le service qui garde les
secrets, une implémentation de `Tilttek\PlayerKnowledge\Contract\KnowledgeStoreInterface`, et le bundle définit
`Knowledge` sur lui :

```yaml
tilttek_journal:
    knowledge_store: App\Knowledge\DoctrineKnowledgeStore
```

ou laissez `knowledge_store` à null et définissez `Tilttek\PlayerKnowledge\Knowledge` dans les services de
l'application, avec l'observateur de ses propres événements. Le conteneur refuse de se compiler quand ni l'un ni l'autre
n'est fait.
