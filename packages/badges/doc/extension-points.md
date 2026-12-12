# Extension points

| Point | What an application gives | Where |
|---|---|---|
| `Store\AwardStore`, `Store\ProgressStore`, `Store\ProfileStore`, `Store\GrantStore` | The storage of awards, progress, profiles and consents, in place of the stores in memory | [Writing a store](writing-a-store.md) |
| `Measures` | The values the `Measure` criteria read — a balance of points, a level — from the application's other packages | [Badges and criteria](criteria.md#criteria) |
| `Criterion\Criterion`, `Criterion\Leaf` | A criterion of its own, built in code beside the built-in ones | [Badges and criteria](criteria.md#criteria) |
| `AwardObserver` | What is done when a member earns or loses a badge: a notification, a reward | [Awarding](awarding.md) |
| `Contract\Team` | Who tries the draft badges | [Archives and drafts](archives-and-drafts.md) |
| `Contract\Holders` | How many members are active, and how many hold a badge, counted from the journal and the awards | [Rarity](rarity.md) |
| `Contract\ClaimStore` | The storage of requests and nominations, in place of `Store\InMemoryClaimStore` | [Requests and nominations](claims.md) |
| `Contract\Wallet` | The points a member earned and their spending, from `tilttek/points` | [Points and founders](points-and-founders.md) |
| `Contract\Friends` | The site's circle of friends | [The public side](public.md) |
| `Contract\Earners` | The members who show a badge, in place of `Store\InMemoryProfileStore` | [The public side](public.md) |
| `Psr\EventDispatcher\EventDispatcherInterface`, through `tilttek/sets` | The handlers that grant the rewards of a completed set | [Sets of badges](sets.md) |
| `ShareChannel` | Where a member shares an achievement, when they ask for it | [What a member shows](showing.md) |
| `Psr\Clock\ClockInterface` | The clock the services read: the system's in production, a fixed one in tests | [Testing](testing.md) |

Every point is passed to the constructor of the service that uses it; the services keep no state of their own between
two calls.
