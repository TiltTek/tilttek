<!-- phil-dev source-sha256=f4cb4f93dba7da0a3d3e34f77b9d79b2b717c4a7df7c4b2dbc3aee5b11765c45 -->
# Mise à niveau

## De 0.4 à 0.5

**Gabarits et code qui lisent `view.results[].dice`.** Les sommes d'un groupe, `{4d6, 3d8}kh1`, ne sont plus parmi les
dés : elles sont dans `groups`, chacune avec son numéro, sa somme, si elle a compté et ses dés, et `loose` contient les
dés lancés hors des groupes. Les dés d'une somme écartée sont maintenant `kept: false`. Une copie d'`_entry.html.twig`
laissée telle quelle montre les dés sans les sommes ; reprenez celle du bundle pour montrer les groupes et les mots d'un
détail partiel.

**Une copie d'`overlay.html.twig`** écrit `faces` avec `JSON_FORCE_OBJECT`, et donne au contrôleur ses nouvelles valeurs
`stopped`, `group` et `partial`.

**Un catalogue dans une autre langue** gagne `tower.group`, `tower.partial`, `tower.offline_without_log` et
`tower.stopped`.

**La charge utile** gagne `dropped_at`, et `partial`, `group`, `place` et `totals` dans les résultats ; rien n'en est
retiré. Les sommes d'un groupe qui les trie sont maintenant dans l'ordre de ses expressions.

Il n'y a pas de migration. L'accès d'un spectateur qui part est renouvelé pour vous dès qu'un
[`TableDepartures`](extension-points.md#quand-un-spectateur-perd-laccès) nomme les événements de l'application ; d'ici
là, continuez d'appeler `renew()`.

## De 0.3 à 0.4

Avant la 0.4, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants prennent maintenant
`utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et chaque ligne
est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. Le serveur réécrit les tables et retient les écritures
pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà les octets,
il n'y a rien à exécuter.

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux identifiants
qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une table dont
l'identifiant diffère ainsi de celui d'une table qui a une tour est refusée par une `InvalidArgumentException`, et rien
n'est écrit. Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre
de ligne ; renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque
table et colonne qui contient un identifiant de l'application :

```sql
SELECT tower_table FROM tilttek_dice_tower_drop WHERE tower_table LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les identifiants qui diffèrent par la casse ou les
accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste, `app_user` et
`id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation par défaut du
serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Chaque jet déposé a gardé sa propre table. Jusqu'à la migration, deux telles tables comptaient leurs positions ensemble
et montraient les jets l'une de l'autre ; à partir de la migration, chacune a les siens, avec des trous là où étaient
ceux de l'autre.

## Depuis la 0.2.1

`dropped_at` est en UTC, et `TowerDrop::droppedAt()` la donne en UTC. Jusqu'à la 0.2.1, elle gardait l'heure locale du
fuseau de l'horloge de l'application, que Doctrine relisait dans le fuseau de PHP. La colonne ne change pas :
`doctrine:migrations:diff` ne trouve rien.

Une application dont l'horloge donne l'UTC n'a rien à faire. Une autre convertit une fois les dépôts déjà gardés, dans
une migration lancée pendant qu'aucun jet n'est déposé. Depuis America/Toronto, sur PostgreSQL :

```sql
UPDATE tilttek_dice_tower_drop SET dropped_at = (dropped_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

Sur MySQL, une fois ses tables de fuseaux chargées, sans lesquelles `CONVERT_TZ()` donne `NULL` :

```sql
UPDATE tilttek_dice_tower_drop SET dropped_at = CONVERT_TZ(dropped_at, 'America/Toronto', 'UTC');
```

## De 0.1.4 à 0.1.5

### Les positions, comptées par table

Les positions d'une table ne viennent plus d'une seule séquence pour toutes les tours : chaque table compte les
siennes, à partir de 1, avec le curseur gardé dans la nouvelle table `tilttek_dice_tower_cursor`, et les dépôts ont
pour clé leur table et leur position. La migration renumérote les dépôts déjà gardés, dans leur ordre, et fait partir
le curseur de chaque table de sa dernière position ; tant qu'elle n'a pas tourné, le bundle ne peut garder aucun
nouveau dépôt. Une page ouverte pendant la migration montre les positions d'avant : rechargez-la.

Sur PostgreSQL :

```sql
ALTER TABLE tilttek_dice_tower_drop ALTER position DROP IDENTITY IF EXISTS;
ALTER TABLE tilttek_dice_tower_drop DROP CONSTRAINT tilttek_dice_tower_drop_pkey;
DROP INDEX tilttek_dice_tower_table;
UPDATE tilttek_dice_tower_drop SET position = -position;
UPDATE tilttek_dice_tower_drop AS d SET position = r.n
    FROM (SELECT position AS old, ROW_NUMBER() OVER (PARTITION BY tower_table ORDER BY position DESC) AS n FROM tilttek_dice_tower_drop) AS r
    WHERE d.position = r.old;
ALTER TABLE tilttek_dice_tower_drop ADD PRIMARY KEY (tower_table, position);
CREATE TABLE tilttek_dice_tower_cursor (tower_table VARCHAR(320) NOT NULL, last_position INT NOT NULL, generation INT NOT NULL, PRIMARY KEY (tower_table));
INSERT INTO tilttek_dice_tower_cursor (tower_table, last_position, generation)
    SELECT tower_table, MAX(position), 0 FROM tilttek_dice_tower_drop GROUP BY tower_table;
```

Sur MySQL 8 et MariaDB 10.2 ou plus récent :

```sql
ALTER TABLE tilttek_dice_tower_drop MODIFY position INT NOT NULL, DROP PRIMARY KEY, DROP INDEX tilttek_dice_tower_table;
UPDATE tilttek_dice_tower_drop SET position = -position;
UPDATE tilttek_dice_tower_drop AS d
    JOIN (SELECT position AS old, ROW_NUMBER() OVER (PARTITION BY tower_table ORDER BY position DESC) AS n FROM tilttek_dice_tower_drop) AS r
    ON d.position = r.old
    SET d.position = r.n;
ALTER TABLE tilttek_dice_tower_drop ADD PRIMARY KEY (tower_table, position);
CREATE TABLE tilttek_dice_tower_cursor (tower_table VARCHAR(320) NOT NULL, last_position INT NOT NULL, generation INT NOT NULL, PRIMARY KEY (tower_table));
INSERT INTO tilttek_dice_tower_cursor (tower_table, last_position, generation)
    SELECT tower_table, MAX(position), 0 FROM tilttek_dice_tower_drop GROUP BY tower_table;
```

Les positions sont d'abord rendues négatives, pour qu'un dépôt renuméroté ne croise jamais un dépôt qui ne l'est pas
encore ; les positions négatives en ordre décroissant sont les anciennes en ordre croissant.
`doctrine:migrations:diff` ne trouve ensuite plus rien à changer.

### Renouveler un sujet

Quand un spectateur perd l'accès à une table, l'application appelle `DiceTower::renew($table)`
([La tour en PHP](tower.md)). Une implémentation de `TowerDropRepository` à elle ajoute `generation()` et `renew()`,
et une de `TowerPublisher`, `renewed()`. Une table jamais renouvelée garde le sujet qu'elle avait.
