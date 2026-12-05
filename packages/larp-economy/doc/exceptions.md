# Exceptions

Every exception of the library implements `Exception\LarpEconomyExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidLarpEconomy` | `InvalidArgumentException` | A coin system, an amount, a key, a cause, a holder, a need, a pledge or a stored form is out of its shape or its bounds. |
| `InsufficientCoins` | `RuntimeException` | A payment or a withdrawal is larger than the purse it comes from. |
| `CoinMovementConflict` | `RuntimeException` | A key is already written for another movement of coins. |
| `DonationRefused` | `DomainException` | A closed or filled need, a pledge in another state, units that do not fit, no exact match, or points already granted under the key otherwise. |

The refusals of `tilttek/points` and `phil/resource` come back wrapped, with their cause kept as the previous
exception. `UnknownCurrency` of `tilttek/points` is let through as it is: a currency the application did not configure
is an error of its configuration.

## Messages

| Message | Cause |
|---|---|
| `Each coin is a whole multiple of the next smaller one, a different value; "gold" (25) is not one of "silver" (10).` | A coin system that reads two ways. |
| `The purse of "character:7" does not hold 40; nothing was moved.` | A purse too small. |
| `The key "game-12/sale/81f2" is already written for another movement of coins.` | A key reused. |
| `Need "ribbons" lacks 2 units; 3 from pledge "p-81f2" do not fit.` | A lot larger than what remains. |
| `No choice of offered pledges makes the rest of need "ribbons" exactly.` | No exact match. |
