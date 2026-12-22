# The database

## The tables

| Table | One row per | Holds |
|---|---|---|
| `tilttek_collections_copy` | Copy identifier | The item, the owner, the source, when, whether tradable, whether moved and whether foil |
| `tilttek_collections_claim` | Key a copy was given under | The copy, and the member it was given to |
| `tilttek_collections_completion` | Set, member and foil or not | When the member completed the set, or its foil set, first |
| `tilttek_collections_opening` | Opening key | The member, the pack, the seed, its commitment, the client seed, the items and the copies as JSON lists, when |
| `tilttek_collections_choice` | Member and number of sides | The copy the member rolls |
| `tilttek_collections_daily` | Day (`Y-m-d`) | The item and why: `rule`, `drawn` or `chosen` |
| `tilttek_collections_definition` | Kind and code | The definition as JSON, and its position among those of its kind |
| `tilttek_collections_loot` | Activity | The member, the day counted against the cap, the verb, the item, the seed of the draw, the copy, when |

Dates are written in UTC, to the second.

This version adds the `foil` columns of `tilttek_collections_copy` and `tilttek_collections_completion`, false for the
rows already there, puts `foil` in the primary key of the completions, and adds `tilttek_collections_loot`: generate
the migration with `doctrine:migrations:diff` and run it before deploying.

The keys leave `tilttek_collections_copy` for `tilttek_collections_claim`. In the generated migration, between the
creation of the new table and the removal of the column `copy_key`, carry over the keys of the copies that never changed
hands:

```sql
INSERT INTO tilttek_collections_claim (copy_key, copy, member)
SELECT copy_key, id, owner FROM tilttek_collections_copy WHERE moved = FALSE;
```

The key of a copy already traded is dropped on purpose: its first member is no longer known, so it could never be
erased with them. That key may give a copy again. A copy given before this version keeps its identifier, which derives
from its key; only the copies given from now on have one drawn at random.

## Concurrency

The key of a copy, a completion and an opening are inserted by a statement that writes nothing when the row is already
there (`ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR IGNORE` on SQLite; a
plain insertion elsewhere, whose unique violation reaches the caller): two processes giving the same key give one copy.
An opening is inserted with no copies, which reserves its key before any copy is given, and its copies are written by an
update once given: of two processes opening the same key, only the one whose insertion wrote gives copies. A copy
changes hands by an update that names its expected owner, so that two trades of the same copy cannot both pass; run a
trade in a transaction of the connection, as `tilttek/exchange-bundle` does, so that a refused copy rolls the whole
trade back.

## The catalog in the database

With `catalog: doctrine`, `DbalCatalog` serves the catalog from `tilttek_collections_definition` and is the
`WritableCatalog` service: `define(DefinitionKind::Item, 'pirate', [...])` adds or replaces a definition,
`remove(DefinitionKind::Item, 'pirate')` removes one, and the catalog that results is checked whole before anything is
written — an item whose rarity is gone, a pack with nothing to draw, is refused. A definition keeps the position it was
first defined at, so that the rarities keep their order. Define a set before the items that belong to it; a set
without items yet is never complete.
