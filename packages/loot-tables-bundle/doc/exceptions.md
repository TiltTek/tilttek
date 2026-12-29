# Exceptions

| Exception | Thrown when |
|---|---|
| `Domain\Exception\LootDrawRefused` (`DomainException`) | A unit never committed is asked to be drawn while a commitment is required; a draw is revealed or entered twice, or revealed from another seed or from a box changed since its commitment was shown — a new commitment is then offered —; a draw awaits the buyer's answer to a new commitment, or one refused is drawn; an answer is given with no new commitment awaiting it, or a new commitment reuses a seed of the draw; a draw changed since it was read, as when two answers are given at once; the unit of a refusal has no order, no line or no completed payment with its share left; a text option has no list a die draws from; physical dice are entered for a line or an option that is not a box left to draw, or not one code per unit |
| `LogicException` | `LootReengagements::refuse()` without the refunds and the payments of the commerce core, which it registers with DoctrineBundle |
| `Tilttek\LootTables\Exception\InvalidLoot` | The configuration declares a table or a box the library refuses, when the container is compiled |
| `Tilttek\LootTables\Exception\InvalidCode` | A shop code entered at a register does not read as the dice of its box |
| `Tilttek\LootTables\Exception\UnknownLoot` | A draw names a box the catalogue no longer holds |

A `LootDrawRefused` thrown while the order is placed — a text option without a list to draw from — comes out of the
workflow's `place` transition: the order is not to be stored placed.

The commerce core refuses with its own `DrawRefused` an order not paid, or an option whose drawer no service supports.
