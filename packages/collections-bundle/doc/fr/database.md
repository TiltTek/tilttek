<!-- phil-dev source-sha256=5f435028e2cfe14985a61158c035a90dcc2fa06ccd9152814e2c033b509cd529 -->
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
