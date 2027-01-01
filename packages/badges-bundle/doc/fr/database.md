<!-- phil-dev source-sha256=4506fc3af6d9c91a3ea1f73da0f6f6a144579481eec1f8788d24422f7142378f -->
# Les badges dans la base de données

| Table | Une ligne par | Colonnes |
|---|---|---|
| `tilttek_badges_contribution` | badge, chemin et activité | `badge`, `path`, `activity`, `member`, `quantity`, `occurred_at` |
| `tilttek_badges_award` | membre, badge et numéro | `badge`, `member`, `number`, `awarded_at`, `cause`, `manual`, `notice` |
| `tilttek_badges_profile` | membre qui montre un badge | `member`, `shown` (JSON), `featured` (JSON), `title` |
| `tilttek_badges_grant` | membre et application | `member`, `client`, `granted_at` |

Une contribution, une attribution ou un consentement est inséré par une instruction qui n'écrit rien quand sa ligne est
déjà présente, sans interrompre la transaction englobante : `ON CONFLICT DO NOTHING` sur PostgreSQL, `INSERT IGNORE`
sur MySQL et MariaDB, `INSERT OR IGNORE` sur SQLite. Sur une autre plateforme, une insertion simple laisse la violation
d'unicité d'une concurrence atteindre l'appelant. Une annulation lit et supprime les contributions de l'activité dans
une seule transaction. Les dates sont écrites en UTC, à la seconde près.

Un changement de ce que montre un membre verrouille la ligne de son profil jusqu'à son écriture : deux gestes au même
moment se suivent. Sur une autre plateforme que ces quatre, le changement est refusé, plutôt qu'écrit sans verrou.
Depuis la 11.6, MariaDB met fin à une transaction de l'application qui a lu le profil avant qu'un autre geste le
change : relancez cette transaction.

Les membres sont écrits sous forme de références, `member:44`, jusqu'à 320 octets.

La colonne `notice` d'une attribution contient l'avis que la projection doit encore à son observateur : `awarded` tant
que l'événement d'une attribution gagnée par l'activité n'a pas été réparti, `revoked` pour une attribution retirée
tant que l'événement de son retrait n'a pas été réparti — la ligne est alors supprimée —, rien sinon. Une attribution
retirée n'est plus détenue. Une table `tilttek_badges_award` existante reçoit la colonne par la prochaine migration de
l'application.

## Mise à niveau depuis la 0.4

`tilttek_badges_contribution` gagne la colonne `mark`, 64 caractères ou null, que compte le critère `distinct`.
`doctrine:migrations:diff` écrit la migration, et aucune ligne n'est perdue ; sans l'ORM, la boucle
[plus bas](#mise-à-niveau-depuis-la-03) l'ajoute. Exécutez-la avant que le nouveau code ne serve une requête. Les
contributions déjà gardées n'ont pas de marque : quand un badge prend un critère `distinct`, reconstruisez sa projection
avec `tilttek:activity:rebuild`, sinon un badge révocable serait retiré à la prochaine activité du membre.

## Mise à niveau depuis la 0.3

Avant la 0.4, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;

$manager = $connection->createSchemaManager();
$tables = BadgesTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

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

Une projection ne s'arrête pas sur ce refus : elle journalise l'identifiant comme une erreur, saute l'attribution et
continue pour les autres. Corrigez l'un des deux identifiants dans votre application et dans l'activité gardée, puis
reconstruisez la projection. Une reconstruction sans correction donne le même résultat. Toute autre erreur arrête encore
la projection.

Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ;
renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et
colonne qui nomme un membre :

```sql
SELECT member FROM tilttek_badges_award WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Un badge décerné à l'un n'était pas écrit pour l'autre, qui semblait le détenir ; le profil du dernier à l'enregistrer
remplaçait celui de l'autre ; et une application que l'un autorisait à lire ses badges pouvait lire ceux de l'autre.
Après la migration, chaque attribution, profil et consentement appartient à l'identifiant que porte sa ligne.
`tilttek:activity:rebuild badges` décerne de nouveau ce que l'activité a mérité ; demandez aux deux de revoir leur
profil et les applications qu'ils autorisent.
