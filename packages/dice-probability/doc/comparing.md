# Comparing two expressions

```php
public function compare(Node|Pool $first, Node|Pool $second, RoundingMode $rounding = RoundingMode::NegativeInfinity): Versus
```

Two expressions rolled against each other, independently — an attack against a defence, `1d20+5` against `2d10+4`:

```php
$versus = $probabilities->compare($dice->parse('1d20+5'), $dice->parse('2d10+4'));

(string) $versus->first;   // "1000/2000": the first is higher
(string) $versus->tie;     // "100/2000": both are equal
(string) $versus->second;  // "900/2000": the second is higher
```

The three probabilities are exact fractions over the product of both totals, and add up to one. A `Versus` keeps both
distributions, `firstDistribution` and `secondDistribution`. It is estimated when either is: `isEstimated()`, and
`margin()` adds both margins. `remaining()` is the probability that an explosion was cut at its depth in either.

A `Versus` can also be built from two distributions already computed: `new Versus($first, $second)`.

## Intransitive dice

```php
public function duels(array $dice, RoundingMode $rounding = RoundingMode::NegativeInfinity): Duels
```

Several named expressions rolled two by two. A die can beat a second that beats a third that beats the first: A
(2, 2, 4, 4, 9, 9) beats B (1, 1, 6, 6, 8, 8), B beats C (3, 3, 5, 5, 7, 7) and C beats A, each in 20 rolls of 36,
though all three have a mean of 5. The best die then depends on the other's:

```php
$duels = $probabilities->duels(['A' => $dice->parse('1d{a}'), 'B' => $dice->parse('1d{b}'), 'C' => $dice->parse('1d{c}')]);

(string) $duels->versus('A', 'B')->first; // "20/36"
$duels->beats('C', 'A');                  // true
$duels->cycle();                          // ['A', 'B', 'C']
$duels->isIntransitive();                 // true
```

A die beats another when it rolls higher more often than lower; a tie counts for neither, as a half victory to each
would. `cycle()` gives the shortest cycle through the first die, in the given order, that is in one — Efron's four
dice give `['A', 'B', 'C']`, since C also beats A —, and null when the dice can be ranked. `new Duels($distributions)`
takes distributions already computed, by name, at least two; an unknown name is refused with an
`InvalidArgumentException`.
