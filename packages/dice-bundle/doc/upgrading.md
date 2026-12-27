# Upgrading

## From 0.4 to 0.5

Until 0.5, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers now take `utf8mb4_bin`:
`doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is kept. It was
tried on MySQL 8.4 and MariaDB 11.8. The server rewrites the tables and holds the writes meanwhile: choose a quiet
moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two identifiers that
differ by these spaces only, neither reads, replaces nor erases what is the other's. A macro name the first already took
is refused to the second with `InvalidDefinition`, and nothing is written. If a table holds both under one key, the
migration stops on `Duplicate entry` without losing a row; rename or delete the one with the spaces, then run it again.
This query finds them; ask it of each table and column that holds an identifier of the application:

```sql
SELECT owner FROM tilttek_dice_macro WHERE owner LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only identifiers that differ by case or accents are
concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the table and the
column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Each roll kept its own owner. A macro had one row for both owners, under the identifier written first, and holds the
last expression either gave: check it, and define the other owner's again.

## From 0.3 to 0.4

A roll takes at most 1,000 dice and items again — the dice behind `@`, `@1`, `b[…]` and `m[…]`, the totals of a group
`{…}`, the items of a list read by `$1` —: past that, it is refused with `LimitExceeded`, and a roll of the journal that
goes past it no longer replays. Raise the limit to replay such a roll:

```yaml
tilttek_dice:
    limits:
        reused: 5000
```

Each key of `limits` now sets the limit it names. Until 0.3.1, the keys were passed in the order in which they were
written: an application that wrote only some of them, or wrote them in another order than the documentation, ran with
other limits than those it asked for. Check the values it writes; they apply from this version on.

## From 0.2.4 to 0.2.5

`rolled_at` holds the moment of a roll in UTC, and `RecordedRoll::rolledAt()` reads it in UTC, whatever PHP's time
zone. Until 0.2.4, the column kept the wall clock of the date given to `RecordedRoll::record()`, which Doctrine read
back in PHP's time zone. An application that runs in UTC has nothing to do. One whose PHP time zone is another, and
whose clock gave dates in that zone, converts the rows already kept once, here from America/Toronto on PostgreSQL:

```sql
UPDATE tilttek_dice_roll SET rolled_at = (rolled_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

and on MySQL, with the time zone tables loaded:

```sql
UPDATE tilttek_dice_roll SET rolled_at = CONVERT_TZ(rolled_at, 'America/Toronto', 'UTC');
```

## From 0.1 to 0.2

### The journal's table

The table `tilttek_dice_roll` has a nullable `context` column, indexed with `rolled_at`, and a `delivered` column:
whether the `RollRecorded` of the roll was dispatched. Generate the migration:

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

or write it by hand. On MySQL, MariaDB and PostgreSQL:

```sql
ALTER TABLE tilttek_dice_roll ADD context VARCHAR(320) DEFAULT NULL;
CREATE INDEX tilttek_dice_roll_context ON tilttek_dice_roll (context, rolled_at);
ALTER TABLE tilttek_dice_roll ADD delivered BOOLEAN DEFAULT TRUE NOT NULL;
```

The rows already kept have no context and count as dispatched; nothing else changes in them, and they replay as
before.

### The journal's port

`RecordedRollRepository` has two more methods: `getMany(array $ids): array`, the rolls of these identifiers in the order
asked, each once, the unknown ones skipped, for at most `RecordedRollRepository::MANY` identifiers; and
`ofContext(ResourceReference $context, int $limit): array`, the rolls of a context the latest first. An application
with its own implementation of the port adds them. The bundle's implementations, on Doctrine and in memory, have them.

### Rolling

`rollReplayable()` takes the context of a roll, by name, after the rounding:

```php
$dice->rollReplayable('1d20', $member, context: $table);
```

and `DiceRolls` dispatches `RollRecorded` after each replayable roll it saves, when the application has an event
dispatcher. `rollsIn()` and `recorded()` read the journal by context and by identifiers. A call that passed the first
four arguments works unchanged.

`rollReplayable()` also takes a `key`, by name, after the context: the same call with the same key returns the roll
kept instead of rolling again. `RollRecorded` is dispatched at least once: a roll whose listener failed keeps its event
due, and the same keyed call or `DiceRolls::deliver()` dispatches it again. A listener of `RollRecorded` may hear the
same roll twice, and must be idempotent.

### The appearance of a member's dice

`DieAppearance` takes `ink` and `texture` after `image`, by name. An appearance that gave neither works unchanged. The
detail of a roll writes `--tilttek-dice-ink` next to `--tilttek-dice-color` on a coloured set — black or white,
whichever reads better, when the appearance gives no ink — and `data-dice-texture` when there is a texture. A
stylesheet that wrote a fixed colour for the numbers of coloured dice reads `var(--tilttek-dice-ink)` instead; an
overridden `roll_detail.html.twig` adds the two hooks from the bundle's template.

The appearance in the view of a roll, `DiceExtension::view()`, has the keys `ink` and `texture` too.

### The viewer's accessibility

`DiceAppearance::appearance()` takes a third argument, `?Accessibility $viewer = null`: the viewer's accessibility,
standard or high contrast, or null when the page does not know it. An application's own implementation of the port
declares it, even to ignore it — PHP refuses an implementation that drops an argument of its interface. A call with two
arguments works unchanged. `DiceRolls::appearance()`, `DiceExtension::view()` and `dice_roll_detail()` pass it on.
