# Upgrading

## From 0.4 to 0.5

**Templates and code that read `view.results[].dice`.** The totals of a group, `{4d6, 3d8}kh1`, are no longer among
the dice: they are in `groups`, each with its number, its total, whether it counted and its dice, and `loose` holds the
dice rolled outside the groups. The dice of a total left out are now `kept: false`. A copy of `_entry.html.twig` that is
not changed shows the dice without the totals; take the bundle's again to show the groups and the words of a partial
detail.

**A copy of `overlay.html.twig`** writes `faces` with `JSON_FORCE_OBJECT`, and gives the controller its new values
`stopped`, `group` and `partial`.

**A catalogue in another language** gains `tower.group`, `tower.partial`, `tower.offline_without_log` and
`tower.stopped`.

**The payload** gains `dropped_at`, and `partial`, `group`, `place` and `totals` in the results; nothing is taken away.
The totals of a group that sorts them are now in the order of its expressions.

There is no migration. The access of a viewer who leaves is renewed for you once a
[`TableDepartures`](extension-points.md#when-a-viewer-loses-access) names the events of the application; until then, keep
calling `renew()`.

## From 0.3 to 0.4

Until 0.4, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers now take `utf8mb4_bin`:
`doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is kept. It was
tried on MySQL 8.4 and MariaDB 11.8. The server rewrites the tables and holds the writes meanwhile: choose a quiet
moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two identifiers that
differ by these spaces only, neither reads, replaces nor erases what is the other's. A table whose identifier differs so
from one that has a tower is refused with an `InvalidArgumentException`, and nothing is written. If a table holds both
under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the one with the spaces,
then run it again. This query finds them; ask it of each table and column that holds an identifier of the application:

```sql
SELECT tower_table FROM tilttek_dice_tower_drop WHERE tower_table LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only identifiers that differ by case or accents are
concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the table and the
column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each roll dropped kept its own table. Until the migration, two such tables counted their positions together and were
shown each other's rolls; from the migration on, each has its own, with gaps where the other's were.

## From 0.2.1

`dropped_at` holds UTC, and `TowerDrop::droppedAt()` gives it in UTC. Until 0.2.1, it held the wall clock of the time
zone of the application's clock, which Doctrine read back in PHP's time zone. The column does not change:
`doctrine:migrations:diff` finds nothing.

An application whose clock gives UTC has nothing to do. Another converts the drops already kept once, in a migration
run while no roll is dropped. From America/Toronto, on PostgreSQL:

```sql
UPDATE tilttek_dice_tower_drop SET dropped_at = (dropped_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

On MySQL, once its time zone tables are loaded, without which `CONVERT_TZ()` gives `NULL`:

```sql
UPDATE tilttek_dice_tower_drop SET dropped_at = CONVERT_TZ(dropped_at, 'America/Toronto', 'UTC');
```

## From 0.1.4 to 0.1.5

### The positions, counted per table

A table's positions no longer come from one sequence for every tower: each table counts its own, from 1, with the
cursor kept in the new table `tilttek_dice_tower_cursor`, and the drops are keyed by their table and their position.
The migration renumbers the drops already kept, in their order, and starts each table's cursor at its last position;
until it runs, the bundle cannot keep a new drop. A page open across it shows the positions from before: reload it.

On PostgreSQL:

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

On MySQL 8 and MariaDB 10.2 or later:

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

The positions are first made negative, so that a renumbered drop never meets one not yet renumbered; the negative
positions in descending order are the former ones in ascending order. `doctrine:migrations:diff` then finds nothing
left to change.

### Renewing a topic

When a viewer loses access to a table, the application calls `DiceTower::renew($table)`
([The tower in PHP](tower.md)). An implementation of `TowerDropRepository` of its own adds `generation()` and
`renew()`, and one of `TowerPublisher`, `renewed()`. A table never renewed keeps the topic it had.
