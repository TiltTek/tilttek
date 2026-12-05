# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the coins and the points | Pass the `Ledger` of `tilttek/points` the application uses: in memory, Doctrine, or your own. |
| React to a movement, a pledge accepted, a donation received | Listen to `CoinsMoved`, `PledgeAccepted` and `DonationReceived` on the PSR-14 dispatcher. |
| Store the needs and the pledges | Keep the form `toArray()` writes and read it back with `fromArray()`. |
| Show the coins | Read `Coins::toArray()` from `purse()` or `CoinSystem::split()`. |
