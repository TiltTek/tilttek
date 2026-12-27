<!-- phil-dev source-sha256=793e60a0d4eb976bb14d2f78aad049fb1f091cb087e9e8023cabc2f4fd801b8b -->
# Les échanges en base de données

## Les tables

| Table | Contenu |
|---|---|
| `tilttek_exchange_reward` | Le catalogue, avec `catalog: doctrine` : code, prix, devise, stock, période, limite, conditions en liste JSON |
| `tilttek_exchange_reservation` | Une ligne par réservation, sa clé comme clé primaire |
| `tilttek_exchange_stock_lock` | Une ligne par récompense avec un stock ou une limite, mise à jour par chaque réservation pour tenir son verrou |
| `tilttek_exchange_transfer` | Le journal des transferts, sa position en auto-incrément, sa clé unique |
| `tilttek_exchange_offer` | Une ligne par offre, sa clé comme clé primaire |
| `tilttek_exchange_offer_item` | Les objets de chaque offre, dans l'ordre de chaque côté |
| `tilttek_exchange_hold` | Une ligne par objet que retient une offre ouverte, l'objet comme clé primaire |
| `tilttek_exchange_proposer_lock` | Une ligne par membre qui a fait une offre, une empreinte SHA-256 de sa référence comme clé primaire, mise à jour par chaque offre pour tenir son verrou |

`ExchangeSchemaListener` les ajoute au schéma que génère l'ORM pour la connexion des échanges, la table du catalogue
seulement avec `catalog: doctrine`. Ainsi, `doctrine:migrations:diff` les écrit et `doctrine:schema:validate` ne demande
pas de les supprimer.

## Écrit une seule fois, sous verrou

- La réservation d'une récompense avec un stock ou une limite s'exécute dans une transaction qui met d'abord à jour la
  ligne de verrou de la récompense. Elle tient ainsi le verrou en écriture de la ligne (ou, sur SQLite, le verrou de
  toute la base) jusqu'à la fin de la transaction : deux réservations de la même récompense comptent les unités
  retenues l'une après l'autre. Sur MySQL et MariaDB, le compte est une lecture qui verrouille (`FOR UPDATE`) : en
  `REPEATABLE READ`, une lecture simple voit l'instantané de la première lecture de la transaction, pris avant le
  verrou ou par une transaction englobante, et manquerait une réservation écrite entre-temps.
  À partir de MariaDB 11.6.2, dont `innodb_snapshot_isolation` est activé par défaut, une réservation dans une
  transaction que l'application a ouverte échoue avec une `DeadlockException` quand un autre processus a réservé la
  récompense depuis la première lecture de cette transaction : relancez la transaction.
- Les lignes qui doivent être écrites une seule fois sont insérées par une instruction qui n'écrit rien quand la clé
  existe : `ON CONFLICT DO NOTHING` sur PostgreSQL, `INSERT IGNORE` sur MySQL et MariaDB, `INSERT OR IGNORE` sur
  SQLite. Ailleurs, c'est une insertion simple, dont la violation d'unicité parvient à l'appelant.
- Une offre, et une contre-offre, s'exécute dans un `DbalTransaction` qui met d'abord à jour la ligne de son
  proposant dans `tilttek_exchange_proposer_lock`, insérée d'abord quand il n'y en a pas : deux offres du même membre
  comptent leurs offres contre l'allocation l'une après l'autre. `DbalOfferStore::lockProposer()` refuse de s'exécuter
  hors d'une transaction de la connexion, où le verrou serait relâché aussitôt. La ligne nomme le membre par une
  empreinte seulement, et elle est supprimée quand le membre est effacé.
- Une offre retient chaque objet offert en l'insérant dans `tilttek_exchange_hold` : un objet qu'une autre offre ouverte
  retient est refusé, et la transaction de l'offre est annulée.
- Une réservation quitte l'état `paying` puis l'état `reserved`, et une offre l'état `open`, par une mise à jour qui
  nomme l'état quitté : un seul processus la fait changer. Une réservation en paiement est écrite avant la dépense de
  ses points et devient réservée une fois qu'ils le sont.

Les moments sont des colonnes du type `datetime_utc_immutable`, et leurs paramètres sont liés avec ce type : un moment
de n'importe quel fuseau est stocké en UTC, à la seconde, comparé en UTC et relu en UTC.

## Une seule transaction

`DbalTransaction` exécute dans une seule transaction de la connexion les étapes qui écrivent dans plus d'un
stockage, ou qui comptent sous un verrou : une offre (le proposant verrouillé, l'allocation comptée de nouveau, l'offre
ouverte), une acceptation (l'offre fermée, les points déplacés, les objets changés de mains) et une contre-offre ; un
transfert (les points déplacés et la ligne du journal, l'allocation étant comptée de nouveau une fois que le registre
détient le verrou de celui qui donne) ; une réservation annulée ou expirée et la remise de ses points. Le registre de
`tilttek/points-bundle` et l'inventaire des échanges n'y prennent part que sur cette même connexion : le bundle la
vérifie à la compilation du conteneur (`OneConnectionPass`) et refuse :

- un registre de points sur une autre connexion, ou en mémoire (`store: memory`), alors que les échanges sont gardés sur
  une connexion ;
- un inventaire qui indique, par l'étiquette `tilttek_exchange.connection`, qu'il est gardé sur une autre connexion ou
  en mémoire.

Un service étiqueté `tilttek_exchange.connection` donne le nom de sa connexion DBAL dans l'attribut `connection`, ou
null quand il garde son état en mémoire :

```php
$container->register(CardInventory::class)
    ->addTag('tilttek_exchange.connection', ['connection' => 'default']);
```

Un service sans étiquette est lu par ses arguments : une connexion DBAL parmi eux est sa connexion. Un service qui n'en
nomme aucune est laissé à l'application, qui le garde alors elle-même sur la connexion des échanges ;
`CollectionsInventory` de `tilttek/collections-bundle` porte l'étiquette.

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
use Tilttek\ExchangeBundle\Infrastructure\Doctrine\ExchangeTables;

$manager = $connection->createSchemaManager();
$tables = ExchangeTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

Ajoutez `catalog: false` quand le catalogue n'est pas gardé en base de données : sa table n'existe pas.

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Deux
objets de la sorte ne sont jamais retenus en même temps : l'offre qui retiendrait le second est refusée avec
`ExchangeRefused`, pour `Refusal::AlreadyHeld`. Si une table contient les deux sous une même clé, la migration s'arrête
sur `Duplicate entry` sans perdre de ligne ; renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette
requête les trouve ; posez-la à chaque table et colonne qui nomme un membre :

```sql
SELECT member FROM tilttek_exchange_reservation WHERE member LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque réservation, transfert et offre a gardé sa ligne, sous le membre qui l'a faite, et se lit séparément à partir de
la migration. Jusque-là, les unités de l'un comptaient dans les limites de l'autre, chacun voyait les échanges de
l'autre, et un effacement ou un export touchait les deux. Une clé ou un objet qui ne diffère d'un autre que par la casse
ou les accents était pris pour lui : une deuxième réservation sous une telle clé n'était pas écrite, et un objet ne
pouvait pas être offert pendant que l'autre était retenu.
