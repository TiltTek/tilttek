<!-- phil-dev source-sha256=c6bcd46cd49b168570828ea296cdb9c8197839373f821351e74cd2af0ae8911e -->
# Mise à niveau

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
