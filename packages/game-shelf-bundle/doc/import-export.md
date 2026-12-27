# Import and export

## The collection file

A member exports their collection from BoardGameGeek or RPGGeek and sends the CSV file, 2 MiB and 20 000 rows at most.
`tilttek/game-catalog` reads the identifier of each game, its statuses, the priority of the wish and the plays, and
nothing else; no other site is called. The games are those the catalogue of the application holds: nothing is added to
it.

A game owned, held before, preordered or for trade becomes one copy, and a game wished becomes a wish. A later import
updates them. The copies entered by hand never change. The plays of the file replace those of the note, even those typed
by hand, unless the file says 0.

## Synchronizing

By default, a copy imported before that the file no longer names stays as it is. The member may ask to mark those as
previously owned. The bundle does it only when the file can say so, and adds the file otherwise:

| What is wrong with the file | Why nothing is marked |
|---|---|
| A row could not be read | Its game would look like one the member gave away. |
| It has no column `own` | Every game would. |
| It owns no game | A wishlist exported alone, or an empty file. |

The report then says first that nothing was removed from the shelf, and why: the row that could not be read, by its
number in the file, and how many others. It also gives the counts, the rows left out, the games whose statuses do not go
together and those the catalogue does not hold, 100 of each at most. It waits in the session of the member until their
next import.

Two rows of the same game are no mistake: a member may own two copies. The synchronization goes on, and the import places
one copy; the report asks the member to add the others by hand.

An empty file never empties a shelf. A member who has no game left opens "Remove all my copies", at the bottom of
their shelf: a page says how many copies go, then asks to confirm. The wishes and the notes stay.

## From the code

```php
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\ImportMode;

$report = $imports->import($member, $contents, IdentifierScheme::BoardGameGeek, ImportMode::Synchronize);

$report->copiesAdded;
$report->refusal; // a SyncRefusal when the file was added instead of synchronized
```

`$imports` is the service `Tilttek\GameShelfBundle\Application\CollectionImports`, there when `catalog_store` is set.

## The CSV files

Three files, for the member alone: their copies, their wishlist and their notes, with everything they typed. The games
are written by their identifiers in the catalogue. A cell that a spreadsheet would read as a formula is written as text,
with an apostrophe before it.
