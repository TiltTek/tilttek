# Installation

## Requirements

PHP 8.5 or later with the sodium extension, Symfony 8.2.2 with its Workflow component, Doctrine ORM 3.8 and
DoctrineBundle, `phil/commerce-bundle`, whose order workflow and option drawers the bundle plugs into, and
`tilttek/loot-tables`. The screens and the production sheet are optional: the bundle registers
each when its packages are installed.

| Package | For |
|---|---|
| `symfony/form`, `symfony/options-resolver` | `PhysicalDiceType`, the form of the physical dice |
| `symfony/ux-twig-component`, `symfony/twig-bundle` | `TilttekLootTables:Commitments`, the buyer's draws, and `TilttekLootTables:PhysicalDice`, the form on the register's page |
| `phil/ux-kit-bundle` | The recipes `Card` and `Badge` the buyer's draws are drawn with, through the Symfony UX Toolkit |
| `symfony/console` | `tilttek:loot-tables:replay`, the command that rolls a draw again |
| `symfony/translation` | The words of the form and the components, in English and French |
| `phil/paged-media` | `LootSheetPdf`, the production sheet |

## Installing

```sh
composer require tilttek/loot-tables-bundle
```

The recipe in `recipe/0.1` registers the bundle and copies its configuration; until it is published on a recipes
repository, enable the bundle after the commerce core by hand:

```php
// config/bundles.php
return [
    // …
    Phil\CommerceBundle\PhilCommerceBundle::class => ['all' => true],
    Tilttek\LootTablesBundle\TilttekLootTablesBundle::class => ['all' => true],
];
```

and write its configuration, `config/packages/tilttek_loot_tables.yaml`, as [the configuration](configuration.md)
explains.

For the components, register `TwigComponentBundle`, and install the recipes of the UX kit the buyer's draws are drawn
with:

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card badge; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

## The table of the draws

The bundle maps its entity for Doctrine when DoctrineBundle is installed. Create the table `tilttek_loot_draw` with a
migration:

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

| Column | Holds |
|---|---|
| `id` | 32 hexadecimal digits derived from the order, the line, the option and the unit |
| `order_number`, `line`, `option_code`, `unit` | which unit of which option the draw is for; `order_number` is indexed |
| `drawer` | the drawer the option names |
| `seed`, `commitment` | the secret seed, published in the proof once revealed, and its SHA-256; `null` for physical dice |
| `texts` | the entries a text is drawn from, as they were when committed |
| `box_commitment` | the commitment to the seed and to the box as it stood when the order was placed, `PendingDraw::commitmentTo()`, shown before the payment; `null` for physical dice and for the draws committed before 0.2.0-alpha |
| `offered_seed`, `offered_commitment`, `offered_box_commitment`, `offered_at` | the new seed, kept secret as the first, its commitment and its commitment to the box as it stands, offered when the box changed before the draw |
| `answer`, `answered_at` | the buyer's answer to the new commitment, `accepted` or `refused`, and when |
| `result` | the source and the faces, once revealed or entered |
| `proof` | the published proof of a verifiable draw |
| `drawn` | what the order line keeps |
| `created_at`, `revealed_at` | when it was committed or entered, and revealed |

The dates are kept in UTC, whatever PHP's time zone.

On MySQL and MariaDB, `order_number`, `line`, `option_code` and `drawer` are in `utf8mb4_bin`, which the bundle's
`BinaryKeysListener` sets as the ORM loads the mapping: `A-1` and `a-1` are two orders. PostgreSQL and SQLite tell them
apart by default.

The seed of a draw not yet revealed is a secret: whoever reads it knows the draw before the payment. Keep the table
out of reach of what the buyers see, as any table of the store.

## Upgrading to 0.4.0-alpha

On MySQL and MariaDB, `order_number`, `line`, `option_code` and `drawer` take the `utf8mb4_bin` collation, as the order
numbers of `phil/commerce-bundle` 0.8 do. `doctrine:migrations:diff` writes one migration for both packages; run it
with `doctrine:migrations:migrate`. Every row is kept. The server rewrites the table and holds the writes meanwhile:
choose a quiet moment for a large one.

The old collation took `a-1` for `A-1`: a draw written under another case than its order's was found with it, and no
longer is after the migration. The bundle writes the order's exact number; only draws an application made itself may
differ. List them **before** the migration, while the two numbers are still equal. Nothing listed, nothing to do:

```sql
SELECT o.number, d.order_number, d.id FROM phil_commerce_order o
    JOIN tilttek_loot_draw d ON d.order_number = o.number AND CAST(d.order_number AS BINARY) <> CAST(o.number AS BINARY);
```

The `id` of a draw is derived from the order's exact number, and the bundle reads a draw by it to reveal it: a draw
listed never served the order it was shown with. Nothing is to be corrected in it; delete it when no order has the
number it holds.

On every platform, the same migration adds the column `version` to `tilttek_loot_draw`, with `1` for the rows already
there: it refuses the second of two answers given at once. Run it before the new code serves requests, which reads the
column.

## Upgrading from 0.3.1-alpha

`created_at`, `revealed_at`, `offered_at` and `answered_at` hold UTC, and `LootDraw` gives them in UTC. Until
0.3.1-alpha, they held the wall clock of the time zone of the application's clock, which Doctrine read back in PHP's
time zone. The columns do not change: `doctrine:migrations:diff` finds nothing.

An application whose clock gives UTC has nothing to do. Another converts the draws already in the table once, in a
migration run while no order is placed or paid. From America/Toronto, on PostgreSQL:

```sql
UPDATE tilttek_loot_draw SET
    created_at = (created_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    revealed_at = (revealed_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    offered_at = (offered_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC',
    answered_at = (answered_at AT TIME ZONE 'America/Toronto') AT TIME ZONE 'UTC';
```

On MySQL, once its time zone tables are loaded, without which `CONVERT_TZ()` gives `NULL`:

```sql
UPDATE tilttek_loot_draw SET
    created_at = CONVERT_TZ(created_at, 'America/Toronto', 'UTC'),
    revealed_at = CONVERT_TZ(revealed_at, 'America/Toronto', 'UTC'),
    offered_at = CONVERT_TZ(offered_at, 'America/Toronto', 'UTC'),
    answered_at = CONVERT_TZ(answered_at, 'America/Toronto', 'UTC');
```

## Upgrading to 0.3.0-alpha

Six columns are new, all nullable. `doctrine:migrations:diff` writes their migration; on PostgreSQL it is:

```sql
ALTER TABLE tilttek_loot_draw ADD offered_seed VARCHAR(64) DEFAULT NULL, ADD offered_commitment VARCHAR(64) DEFAULT NULL,
    ADD offered_box_commitment VARCHAR(64) DEFAULT NULL, ADD offered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
    ADD answer VARCHAR(16) DEFAULT NULL, ADD answered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
```

On MySQL, `DATETIME` takes the place of `TIMESTAMP(0) WITHOUT TIME ZONE`. The draws already in the table keep `null`:
none was offered a new commitment.

## Upgrading to 0.2.0-alpha

The column `box_commitment` is new. `doctrine:migrations:diff` writes its migration; on MySQL and PostgreSQL it is:

```sql
ALTER TABLE tilttek_loot_draw ADD box_commitment VARCHAR(64) DEFAULT NULL;
```

The draws already in the table keep `null`: they were shown the commitment of their seed alone, and are still revealed
and verified against it. Do not fill the column from the boxes as they stand now: a box changed since the order was
placed would then be the one the commitment binds, not the one the buyer was shown.
