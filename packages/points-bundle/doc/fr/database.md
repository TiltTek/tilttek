<!-- phil-dev source-sha256=aa307d4df5715050d210ca46d0c401514569c1c9b335b4b9429dbcae6d8db101 -->
# Le registre en base de données

## Les tables

| Table | Colonnes | Index |
|---|---|---|
| `tilttek_points_movement` | `position` (auto-incrément), `movement_key` (400), `kind` (16), `currency` (32), `debit` et `credit` (340), `amount` (bigint), `occurred_at`, `recorded_at`, `cause` (255, null), `reverses` (400, null) | unique `movement_key` ; `debit, currency` ; `credit, currency` ; `cause` ; `kind, occurred_at` |
| `tilttek_points_lock` | `account` (340), `currency` (32), `payments` (bigint) | clé primaire sur `account, currency` |
| `tilttek_points_lots` | `account` (340), `currency` (32), `position` (bigint), `lots` (texte, JSON) | clé primaire sur `account, currency` |

Le registre n'a pas de colonne de solde : un solde est la somme des mouvements d'un compte, calculée en SQL. Une ligne
de verrou ne contient pas non plus de montant : elle compte les paiements et les expirations faits à partir du compte,
et existe pour que chacun puisse la verrouiller. Une ligne de `tilttek_points_lots` est le point de reprise des lots
d'un compte que l'expiration a gardé : la position où il en est et, en JSON, les lots auxquels il reste des points, la
dette et ce que chaque retenue ouverte a pris aux lots. Il n'est remplacé que par un point de reprise à une position
plus loin, supprimé avec les mouvements du membre, et supprimé pour tous les comptes quand les mouvements dérivés sont
oubliés.

## Écrit une seule fois

`DbalLedger` cherche d'abord la clé. Si elle n'existe pas, il insère le mouvement par une instruction qui n'écrit rien
si un autre processus a écrit la même clé entre-temps, sans interrompre la transaction qui l'entoure :

| Plateforme | Insertion |
|---|---|
| PostgreSQL | `INSERT … ON CONFLICT (movement_key) DO NOTHING` |
| MySQL, MariaDB | `INSERT IGNORE …` |
| SQLite | `INSERT OR IGNORE …` |
| Autres | `INSERT …`, dont la violation d'unicité dans une telle course parvient à l'appelant |

Le mouvement est ensuite relu : l'appelant obtient la ligne que la base a gardée, et `MovementConflict` quand cette
ligne est un autre mouvement.

## Paiements

Une dépense ou un transfert s'exécute dans une transaction qui insère la ligne de verrou du payeur si elle manque, puis
la met à jour. La mise à jour tient le verrou en écriture de la ligne sur PostgreSQL, MySQL, MariaDB et SQL Server, et
le verrou de toute la base sur SQLite, jusqu'à la fin de la transaction. Ce n'est qu'ensuite que la transaction cherche
la clé du mouvement, calcule le solde et n'écrit le mouvement que si le solde le couvre. Deux paiements à partir du même
compte au même moment sont vérifiés l'un après l'autre, et le second lit les mouvements que le premier a validés ; une
ligne de verrou qui ne peut pas être mise à jour arrête le paiement avec une `LogicException`.

Sur MySQL et MariaDB, dont l'isolation par défaut, REPEATABLE READ, tient les lectures d'une transaction à l'instantané
de sa première lecture, la transaction du paiement s'exécute en READ COMMITTED. Un paiement fait dans une transaction
que l'application a déjà ouverte ne peut pas en changer l'isolation : il lit le mouvement et le solde avec
`LOCK IN SHARE MODE`, qui lit les dernières lignes validées, quoi que la transaction ait lu avant. À partir de MariaDB
11.6.2, dont `innodb_snapshot_isolation` est activé par défaut, un tel paiement échoue avec une `DeadlockException`
quand un autre processus a payé à partir du compte depuis la première lecture de la transaction : relancez la
transaction.

## Expirations

Une expiration prend la même ligne de verrou qu'un paiement, puis compte les mouvements du compte dans la devise après
la position jusqu'où ses lots ont été lus, et n'écrit l'expiration que s'il n'y en a aucun : une dépense glissée entre
les deux renvoie l'expiration relire les lots. Sur MySQL et MariaDB, elle lit en READ COMMITTED, ou avec
`LOCK IN SHARE MODE` dans une transaction que l'application a ouverte, comme un paiement.

## Dates

Les moments sont écrits en UTC, à la seconde, et relus en UTC. Les bornes de la période d'un plafond sont aussi
comparées en UTC, quel que soit le fuseau horaire dans lequel elles ont été calculées.

## Lignes illisibles

Une ligne dont le montant ou la position n'est pas un entier, dont une colonne de texte ne contient pas de texte, ou
dont la bibliothèque refuse les valeurs (un genre inconnu, un montant négatif) lève une exception plutôt que d'être lue
comme autre chose.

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
use Tilttek\PointsBundle\Infrastructure\Doctrine\PointsTables;

$manager = $connection->createSchemaManager();
$tables = PointsTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Les deux
partagent la ligne de verrou de leurs paiements, ce qui fait seulement attendre l'un après l'autre, et le premier seul
garde ses lots d'avance : ceux du second sont comptés à partir de ses mouvements chaque fois. Si une table contient les
deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ; renommez ou supprimez celle
qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et colonne qui nomme un membre :

```sql
SELECT credit FROM tilttek_points_movement WHERE credit LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque mouvement a gardé sa ligne, sous le compte pour lequel il a été écrit. Jusqu'à la migration, le solde de l'un ou
de l'autre était la somme des points des deux, et chacun pouvait les dépenser : à partir de la migration, chaque solde
est le sien, et peut être négatif pour qui a dépensé les points de l'autre. Les lots gardés pour l'expiration tenaient
les points des deux : supprimez-les tous après la migration, la prochaine expiration les relit des mouvements.

```sql
DELETE FROM tilttek_points_lots;
```

Un mouvement dont la clé ne diffère d'une autre que par la casse ou les accents était refusé, ou n'était pas écrit :
reconstruisez ceux que l'activité a rapportés avec `tilttek:activity:rebuild points`, qui supprime aussi les lots.
