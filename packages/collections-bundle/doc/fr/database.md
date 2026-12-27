<!-- phil-dev source-sha256=e347dcce74b7dae133ea29dce34a4f15ce0ccbb190c4b98d1c156877e5f0a097 -->
# La base de données

## Les tables

| Table | Une ligne par | Contient |
|---|---|---|
| `tilttek_collections_copy` | Identifiant d'exemplaire | L'objet, le propriétaire, la source, le moment, s'il est échangeable, s'il a été déplacé et s'il est brillant |
| `tilttek_collections_claim` | Clé sous laquelle un exemplaire a été donné | L'exemplaire, et le membre à qui il a été donné |
| `tilttek_collections_completion` | Ensemble, membre et brillant ou non | Le moment où le membre a complété l'ensemble, ou son ensemble brillant, pour la première fois |
| `tilttek_collections_opening` | Clé d'ouverture | Le membre, le paquet, le germe, son engagement, le germe du client, les objets et les exemplaires sous forme de listes JSON, le moment |
| `tilttek_collections_choice` | Membre et nombre de faces | L'exemplaire que lance le membre |
| `tilttek_collections_daily` | Jour (`Y-m-d`) | L'objet et pourquoi : `rule`, `drawn` ou `chosen` |
| `tilttek_collections_definition` | Sorte et code | La définition en JSON, et sa position parmi celles de sa sorte |
| `tilttek_collections_loot` | Activité | Le membre, le jour compté pour le plafond, le verbe, l'objet, le germe du tirage, l'exemplaire, le moment |

Les dates sont écrites en UTC, à la seconde près.

Cette version ajoute les colonnes `foil` de `tilttek_collections_copy` et de `tilttek_collections_completion`, fausses
pour les lignes déjà là, met `foil` dans la clé primaire des complétions, et ajoute `tilttek_collections_loot` :
générez la migration par `doctrine:migrations:diff` et lancez-la avant de déployer.

Les clés quittent `tilttek_collections_copy` pour `tilttek_collections_claim`. Dans la migration générée, entre la
création de la nouvelle table et la suppression de la colonne `copy_key`, reportez les clés des exemplaires qui n'ont
jamais changé de mains :

```sql
INSERT INTO tilttek_collections_claim (copy_key, copy, member)
SELECT copy_key, id, owner FROM tilttek_collections_copy WHERE moved = FALSE;
```

La clé d'un exemplaire déjà échangé est abandonnée à dessein : son premier membre n'est plus connu, elle ne pourrait
donc jamais être effacée avec lui. Cette clé peut donner de nouveau un exemplaire. Un exemplaire donné avant cette
version garde son identifiant, qui dérive de sa clé ; seuls ceux donnés désormais en ont un tiré au hasard.

## Concurrence

La clé d'un exemplaire, une complétion et une ouverture sont insérées par une instruction qui n'écrit rien quand la
ligne est déjà présente (`ON CONFLICT DO NOTHING` sur PostgreSQL, `INSERT IGNORE` sur MySQL et MariaDB, `INSERT OR
IGNORE` sur SQLite ; ailleurs, une insertion simple dont la violation d'unicité atteint l'appelant) : deux processus qui
remettent la même clé remettent un seul exemplaire. Une ouverture est insérée sans exemplaires, ce qui réserve sa clé
avant qu'aucun exemplaire soit remis, et ses exemplaires sont écrits par une mise à jour une fois remis : de deux
processus qui ouvrent la même clé, seul celui dont l'insertion a écrit remet des exemplaires. Un exemplaire change de
mains par une mise à jour qui nomme son propriétaire attendu : deux échanges du même exemplaire ne peuvent donc pas
réussir tous les deux. Exécutez un échange dans une transaction de la connexion, comme le fait
`tilttek/exchange-bundle`, pour qu'un exemplaire refusé annule tout l'échange.

## Le catalogue dans la base de données

Avec `catalog: doctrine`, `DbalCatalog` sert le catalogue à partir de `tilttek_collections_definition` et constitue le
service `WritableCatalog` : `define(DefinitionKind::Item, 'pirate', [...])` ajoute ou remplace une définition,
`remove(DefinitionKind::Item, 'pirate')` en supprime une, et le catalogue qui en résulte est vérifié en entier avant
toute écriture — un objet dont la rareté a disparu, un paquet qui n'a rien à tirer, est refusé. Une définition garde la
position de sa première définition, pour que les raretés gardent leur ordre. Définissez un ensemble avant les objets
qui lui appartiennent ; un ensemble encore sans objets n'est jamais complet.

## Mise à niveau depuis la 0.3

Avant la 0.4, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants prennent maintenant
`utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et chaque ligne
est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. Le serveur réécrit les tables et retient les écritures
pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà les octets,
il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;

$manager = $connection->createSchemaManager();
$tables = CollectionsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux identifiants
qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une clé que le premier
a déjà prise est refusée au second par `IdentifierTaken`, et rien n'est écrit.

Une projection ne s'arrête pas sur ce refus : elle journalise l'identifiant comme une erreur, saute la série complétée
et continue pour les autres. Corrigez l'un des deux identifiants dans votre application et dans l'activité gardée, puis
reconstruisez la projection. Une reconstruction sans correction donne le même résultat. Toute autre erreur arrête encore
la projection.

Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ;
renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et
colonne qui contient un identifiant de l'application :

```sql
SELECT owner FROM tilttek_collections_copy WHERE owner LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les identifiants qui diffèrent par la casse ou les
accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste, `app_user` et
`id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation par défaut du
serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque exemplaire a gardé son propre propriétaire. La complétion d'une série et le choix d'un dé avaient une seule ligne
pour les deux membres, sous l'identifiant écrit en premier : cette ligne lui reste, et l'autre membre n'en a pas tant
qu'il ne complète pas la série de nouveau ou ne choisit pas ses dés.
