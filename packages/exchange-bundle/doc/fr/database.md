<!-- phil-dev source-sha256=978b400c2919935e815d9ed3f7d08c306a3fcdf32456c605bc6687ad5668c253 -->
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
