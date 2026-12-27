<!-- phil-dev source-sha256=14c4e82353032b634f881d28fe5668af02d7278e6a5cc8a721014e7bfac24b07 -->
# Base de données

## `tilttek_advent_calendar_opening`

Les ouvertures, par Doctrine DBAL. La table est ajoutée au schéma que l'ORM génère pour la connexion configurée par
`OpeningsSchemaListener`, de sorte que `doctrine:migrations:diff` écrit sa migration et que `doctrine:schema:validate`
ne demande pas de la supprimer. Sans l'ORM, créez-la à partir de `AdventCalendarTables::configure($schema, $platform)`.

| Colonne | Type | Contient |
|---|---|---|
| `calendar` | `string(64)` | L'identifiant du calendrier. |
| `member` | `string(320)` | La référence du membre, `member:44`. |
| `day` | `smallint` | La case. |
| `opened_at` | `datetime_immutable` | Quand elle a été ouverte pour la première fois, en UTC, à la seconde. |
| `delivered` | `boolean`, faux par défaut | Si son `BoxOpened` a été envoyé sans exception. |
| `surprise` | `json`, facultatif | La surprise que la case contenait à son ouverture ; nulle pour une ligne plus ancienne que la colonne. |

La clé primaire `(calendar, member, day)` est la garde qui fait qu'une ouverture n'arrive qu'une fois : deux requêtes
qui ouvrent la même case en même temps insèrent toutes deux, l'une gagne, et l'autre apprend que la case était déjà
ouverte. L'insertion s'exécute dans une transaction à elle, imbriquée dans celle de l'appelant, de sorte que
l'insertion refusée ne gâche jamais une transaction que PostgreSQL abandonnerait autrement. L'index
`tilttek_advent_calendar_opening_member` sert l'export et l'effacement d'un membre.

Une ouverture est insérée avec `delivered` faux. Une fois son `BoxOpened` envoyé sans exception, une seule mise à jour
conditionnelle le passe à vrai ; un écouteur qui a échoué le laisse faux, et la prochaine ouverture du calendrier par le
membre, ou `AdventCalendar::deliver()`, l'envoie de nouveau. Les écouteurs de `BoxOpened` sont donc idempotents.

## `tilttek_advent_calendar`

Les calendriers que le site modifie, associés par l'ORM à `CalendarRecord` : `id`, `title`, `timezone`, `first_date`,
`closing_date`, `policy`, `catch_up_days`, `published`, et `surprises` en JSON, une par case dans l'ordre des jours.
La table n'existe qu'avec l'ORM.

## Mise à niveau depuis la 0.2

Avant la 0.3, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\AdventCalendarBundle\Infrastructure\Doctrine\AdventCalendarTables;

$manager = $connection->createSchemaManager();
$tables = AdventCalendarTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une table
garde un seul des deux sous une clé : écrire le second lève `InvalidCalendar`, et la ligne du premier reste telle
quelle. Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de
ligne ; renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque
table et colonne qui nomme un membre :

```sql
SELECT member FROM tilttek_advent_calendar_opening WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Une case ouverte par l'un l'était pour l'autre, qui ne pouvait pas l'ouvrir et ne recevait rien. Après la migration,
chaque ouverture appartient au membre qui l'a faite : l'autre peut ouvrir les cases que la règle du calendrier permet
encore. Donnez-lui les surprises des cases qui sont fermées.
