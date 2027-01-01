# Badges against points, and badges for the first members

## Against earned points

A badge can open against points the member earned, never bought: a price in a currency of the application, opened by
the member's gesture or as soon as they have earned enough.

```php
$catalog = Catalog::fromArray([
    'patron' => ['price' => ['amount' => 500], 'criterion' => ['manual' => true]],
    'veteran' => ['price' => ['amount' => 1000, 'unlock' => 'automatic', 'currency' => 'points'], 'criterion' => ['manual' => true]],
]);

$unlocks = new Unlocks($badges, $wallet);
$unlocks->unlock($member, 'patron');  // spends 500 points and awards the badge
$unlocks->sweep($member);             // awards every automatic badge the points earned reach
```

- **By a gesture** (`gesture`, the default): `unlock()` spends the points through the wallet, under the key
  `badge:<code>:<member>`, then awards the badge by hand, its cause `points:<amount>`. A retry spends nothing twice;
  a badge already held costs nothing more. Without the points, `NotEarned` is raised and nothing is awarded.
- **Automatically** (`automatic`): `sweep()`, which the application calls after the member earns points, awards each
  such badge whose price the points earned reach. Those points are not spent: the badge marks a milestone.

A badge with a price is not repeatable. The application gives a `Contract\Wallet`: with `tilttek/points`, `earned()`
reads `Points::earned()` over the earning rules that count, and `spend()` calls `Points::spend()` and answers false on
`InsufficientPoints`. Neither transfers from other members nor refunds count as earned.

When the badge also has a limit, the place is taken first and given back if the points are missing. A process stopped
in between leaves the badge without the spending, never the reverse.

## For the first members

A limit keeps a badge for its first members — the hundred founders of a site, announced as such. Whether a site has
any is its choice: a badge has no limit unless the catalog gives one.

```php
'founder' => ['limit' => 100, 'criterion' => ['manual' => true]],
```

The holders are counted through `Contract\Holders`, given to `Badges` and to `BadgeProjection`. Once the limit is
reached, an award by hand raises `LimitReached`, and the activity awards the badge to no one else; a member who holds
it keeps it, and a repeatable one is earned again. Without the holders, the projection awards a limited badge to no
one, and `Badges` refuses it with an `InvalidBadge`. Two awards made at the same time may both see one place left: a
limit holds to the award or two.
