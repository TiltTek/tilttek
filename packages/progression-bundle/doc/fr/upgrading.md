<!-- phil-dev source-sha256=1eb5b93d52f36664979417bbdcfc827e00cfcbc2ab6fc892d7f401f71bf2898c -->
<!-- phil-dev source-sha256=0 -->
# Mise à niveau

## De la 0.6 à la 0.7

Avant la 0.7, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

$manager = $connection->createSchemaManager();
$tables = ProgressionTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une table
garde un seul des deux sous une clé : écrire le second lève `IdentifierTaken`, et la ligne du premier reste telle
quelle.

Une projection ne s'arrête pas sur ce refus : elle journalise l'identifiant comme une erreur, saute le jalon ou la série
et continue pour les autres. Corrigez l'un des deux identifiants dans votre application et dans l'activité gardée, puis
reconstruisez la projection. Une reconstruction sans correction donne le même résultat. Toute autre erreur arrête encore
la projection.

Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ;
renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et
colonne qui nomme un membre :

```sql
SELECT member FROM tilttek_progression_streak_state WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Leur expérience s'additionnait, un jalon atteint par l'un n'était pas écrit pour l'autre, et les séries, les pauses et
le rappel du dernier remplaçaient ceux de l'autre. Après la migration, chaque ligne appartient à l'identifiant qu'elle
porte : `tilttek:activity:rebuild progression` calcule de nouveau ce que l'activité a apporté, et qui a perdu une pause
ou un rappel les règle de nouveau.

## De la 0.5 à la 0.6

`tilttek/progression` 0.6 est exigé. Son `StreakStore` gagne `markReminded()` : une application qui met un alias vers
[son propre magasin](extension-points.md) ajoute la méthode, comme le décrivent les
[notes de mise à niveau de la bibliothèque](https://github.com/tilttek/progression/blob/main/doc/fr/upgrading.md). Les
tables ne changent pas, et une application sur les magasins du bundle ne change rien.

Un rappel revenu après qu'un membre l'a coupé ou a été effacé, avant la 0.6, est encore dans
`tilttek_progression_streak_reminder`. Rien dans la table ne le distingue d'un rappel que le membre veut : retirez les
lignes des membres effacés, que l'application connaît, et laissez les autres couper le leur de nouveau.
