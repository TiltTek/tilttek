<!-- phil-dev source-sha256=e0639649666048ebff7dde423dae43333d33c828329f4e8d4f119d5fa93fc8c3 -->
# Installation

```sh
composer require tilttek/play-insights-bundle
```

Inscrivez ensuite le bundle dans `config/bundles.php`, après `phil/reporting-bundle`, dont les tableaux de bord montrent
ses séries :

```php
Phil\ReportingBundle\PhilReportingBundle::class => ['all' => true],
Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle::class => ['all' => true],
```

Le paquet demande PHP 8.5 ou plus récent, Symfony 8.2 ou plus récent et Doctrine DBAL 4.6 ou plus récent.

## La table des comptes

Les comptes sont gardés dans `tilttek_play_insights_tally`, par la connexion Doctrine DBAL de la configuration. Quand
l'ORM est installé, le bundle ajoute la table au schéma que l'ORM génère pour cette connexion :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

| Colonne | Contient |
|---|---|
| `kind` | `quest_step`, `badge`, `level` ou `die`. |
| `day` | Le jour, écrit `Y-m-d` dans le fuseau configuré. |
| `name` | La quête, le badge, la piste ou le type de dé. |
| `part` | L'étape d'une quête ou le niveau d'une piste ; vide sinon. |
| `outcome` | `started`, `succeeded` ou `failed` pour une étape de quête ; vide sinon. |
| `total` | Le compte. |

La table n'a aucune colonne pour une personne, une session, un appareil ou une adresse : cette absence est la garantie.
Sa clé primaire, qui commence par le type et le jour, sert les lectures par période. Sans l'ORM, créez la table à partir
de `PlayInsightsTables::configure($schema, $platform)` dans une migration à vous.

## Mise à niveau depuis la 0.1

Avant la 0.2, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\PlayInsightsTables;

$manager = $connection->createSchemaManager();
$tables = PlayInsightsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**Ce que la collation avait déjà confondu le reste.** Deux quêtes, badges, pistes ou étapes dont les codes ne diffèrent
que par la casse partageaient un seul compte, gardé sous le code compté en premier ce jour-là : rien ne les départage
après coup. À partir de la migration, chacun a le sien. Aucun membre n'est concerné : la table n'en nomme aucun.
