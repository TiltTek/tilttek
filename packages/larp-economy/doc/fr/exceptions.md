<!-- phil-dev source-sha256=43d42d506b21b9990c65ab1ada7349192138dd7e420f11cbcc54c99da8698556 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\LarpEconomyExceptionInterface` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidLarpEconomy` | `InvalidArgumentException` | Un système de pièces, un montant, une clé, une cause, un détenteur, un besoin, une promesse ou une forme stockée sort de sa forme ou de ses bornes. |
| `InsufficientCoins` | `RuntimeException` | Un paiement ou un retrait dépasse la bourse d'où il part. |
| `CoinMovementConflict` | `RuntimeException` | Une clé est déjà écrite pour un autre mouvement de pièces. |
| `DonationRefused` | `DomainException` | Un besoin fermé ou rempli, une promesse dans un autre état, des unités qui ne tiennent pas, aucun appariement exact, ou des points déjà accordés autrement sous la clé. |

Les refus de `tilttek/points` et de `phil/resource` reviennent enveloppés, avec leur cause gardée comme exception
précédente. `UnknownCurrency` de `tilttek/points` passe telle quelle : une monnaie que l'application n'a pas configurée
est une erreur de sa configuration.

## Messages

| Message | Cause |
|---|---|
| `Each coin is a whole multiple of the next smaller one, a different value; "gold" (25) is not one of "silver" (10).` | Un système de pièces qui se lit de deux façons. |
| `The purse of "character:7" does not hold 40; nothing was moved.` | Une bourse trop petite. |
| `The key "game-12/sale/81f2" is already written for another movement of coins.` | Une clé reprise. |
| `Need "ribbons" lacks 2 units; 3 from pledge "p-81f2" do not fit.` | Un lot plus grand que ce qui reste. |
| `No choice of offered pledges makes the rest of need "ribbons" exactly.` | Aucun appariement exact. |
