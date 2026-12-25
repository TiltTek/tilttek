# The loot of the activity

An activity of the members may drop an item, as the tasks of a habit tracker drop eggs and potions: each rule gives the
chance, published in ten-thousandths, that an activity of some verbs drops an item, drawn by rarity among the items of
some sets with the catalog's weights or the rule's. A member gets at most a number of items a day — the cap —, and the
draws can be checked by anyone once the site reveals its salt.

```php
$loot = new ActivityLoot($collections, $drops, [
    new LootRule('quest.completed', 2_500, ['crew']),  // one chance in four
    new LootRule('forum.*', 100),                     // one in a hundred, from every item
], dailyCap: 3, salt: $secret, timezone: new DateTimeZone('America/Toronto'));
$projection = new LootProjection($loot); // hand it to the Projector of tilttek/activity
```

The first rule whose verb pattern matches an activity is its own. `rules()`, `LootRule::probability()` and
`odds(rule)` give what a site publishes: the chance of a drop, then the odds of each item.

## The draw

The draw of an activity depends on its key and the salt only: `Xoshiro256StarStar` seeded by the HMAC-SHA256 of the
activity's key under the salt, then a number from 1 to 10 000, which drops when at most the chance, then the item, as
`Odds::draw()` draws it. The same activity replayed draws the same thing, and an activity that drops nothing draws the
same nothing again: only drops are kept, in a `LootStore`, one per activity.

The site publishes `commitment()`, the SHA-256 of the salt, before using it, and reveals the salt when it changes it —
at the end of a season, for instance —. `verify(drop, salt)` then checks that the seed of a drop is the salt's and that
the rule of its verb, as it is now, drops its item from that seed; with the salt left out, it checks with the site's.

Reveal only a salt drawn at random for the loot and used for nothing else, a new one each season: never a salt that
contains a secret of the application, which the revelation would publish.

## The cap and the projection

The cap counts the drops of a member on the day the activity falls on, in the loot's timezone; an activity beyond it
drops nothing and keeps nothing. `roll(activity)` gives the item under a key derived from the activity's and returns the
`LootDrop`, with `Source::Loot`; the same activity rolled again returns the drop it made, and one that loses the race
for its activity to another process returns the winner's.

`LootProjection` rolls on the verbs of the rules. The cancellation of an activity takes its item back if the member
still has it and never traded it; the drop still counts against the cap of its day. Before a rebuild, the drops of the
period are forgotten, with the copies they gave that never changed hands, then rolled again to the same draws. A drop
whose copy was traded keeps the item it gave, even when the catalog or the rules changed since.
