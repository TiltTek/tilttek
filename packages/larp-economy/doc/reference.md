# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `CoinSystem` | The coins of a game over one base unit: split, value, plain values. |
| `Denomination` | One coin: a code and its value in base units. |
| `Coins` | A handful of coins, counted by code. |
| `Holder` | Who holds a purse: a character or a holder the game plays. |
| `Economy` | Mint, pay, withdraw, balance, purse, statement, circulation, audit. |
| `CoinMovement` | A movement of coins written, or found under its key. |
| `CoinMove` | One line of a purse's statement. |
| `Circulation` | What was struck, what was withdrawn, what remains. |
| `Audit` | The purses listed against the circulation. |
| `Donation\Need` | An item asked for: an exact quantity and points per unit. |
| `Donation\Pledge` | What a player offers for a need, in lots. |
| `Donation\PledgeState` | Offered, accepted, received, withdrawn, declined. |
| `Donation\LotMatcher` | Finds the pledges that make a quantity exactly. |
| `Donation\LotMatch` | The pledges of a match and what is taken from each. |
| `Donation\Allocation` | The units a match takes from one pledge. |
| `Donation\DonationDrive` | Status, accept, accept the suggestion, receive. |
| `Donation\NeedStatus` | Promised, received, remaining, open, suggestion. |
| `Donation\Receipt` | A pledge received and the points granted. |
| `Event\CoinsMoved` | Coins were struck, paid or withdrawn. |
| `Event\PledgeAccepted` | A pledge was accepted for a need. |
| `Event\DonationReceived` | The items of a pledge were received. |
| `Exception\LarpEconomyExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLarpEconomy` | A value out of its shape or bounds. |
| `Exception\InsufficientCoins` | A purse too small. |
| `Exception\CoinMovementConflict` | A key written for another movement. |
| `Exception\DonationRefused` | A step of the drive not allowed. |
