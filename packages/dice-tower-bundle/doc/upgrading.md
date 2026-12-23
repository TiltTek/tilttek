# Upgrading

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
