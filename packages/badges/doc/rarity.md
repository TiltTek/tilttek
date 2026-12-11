# Rarity

The rarity of a badge is the share of the members active over a period who hold it: *held by 4.2 % of active
members*. It is shown only from 20 active members and 5 holders on, so that a small site never tells who holds what;
below, the counts are known and the share is not.

## Counting

The application counts, through `Contract\Holders`, the distinct members of its activity journal from a moment on,
and among them those holding a badge. A database answers each with one query.

```php
use Tilttek\Badges\{Census, RarityScale};

$census = new Census($catalog, $holders, $clock, new RarityScale(
    minimumMembers: 20,
    minimumHolders: 5,
    period: 'P30D',
    labels: ['legendary' => 1, 'rare' => 10, 'uncommon' => 50],
));

$rarity = $census->rarity('ten-games');
$rarity->isShown();  // true from 20 active members and 5 holders
$rarity->percent;    // 8.3, to one decimal
$rarity->label;      // 'rare': the lowest bound the share is under

$census->rarities(); // every badge but the drafts, by code
```

A rarity is counted when it is asked for: keep `rarities()` in a cache, rather than counting at each page. A holder no
longer active over the period counts neither as an active member nor as a holder; a withdrawn award does not count. A
draft has no rarity; an archived badge keeps its own.

## The scale

| Argument | Default | What it says |
|---|---|---|
| `minimumMembers` | 20 | The active members below which no share is shown |
| `minimumHolders` | 5 | The holders below which no share is shown |
| `period` | `P30D` | The ISO 8601 duration over which a member is active |
| `labels` | none | Each label with the share in percent it is under, above 0 and at most 100 |

`Store\InMemoryHolders` counts in memory, from an `InMemoryAwardStore` and the activity noted by `seen()`, for tests
and examples.
