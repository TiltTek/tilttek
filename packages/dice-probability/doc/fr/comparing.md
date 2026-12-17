<!-- phil-dev source-sha256=4a0375bebf116459cb90e3452d7c8156e2ff822dd2c2c91bb81c22f7d7782161 -->
# Comparer deux expressions

```php
public function compare(Node|Pool $first, Node|Pool $second, RoundingMode $rounding = RoundingMode::NegativeInfinity): Versus
```

Deux expressions lancées l'une contre l'autre, de façon indépendante : une attaque contre une défense, `1d20+5` contre
`2d10+4` :

```php
$versus = $probabilities->compare($dice->parse('1d20+5'), $dice->parse('2d10+4'));

(string) $versus->first;   // "1000/2000": the first is higher
(string) $versus->tie;     // "100/2000": both are equal
(string) $versus->second;  // "900/2000": the second is higher
```

Les trois probabilités sont des fractions exactes sur le produit des deux totaux, et leur somme vaut un. Un `Versus`
garde les deux distributions, `firstDistribution` et `secondDistribution`. Il est estimé dès que l'une des deux l'est :
`isEstimated()`, et `margin()` additionne les deux marges. `remaining()` est la probabilité qu'une explosion ait été
coupée à sa profondeur dans l'une ou l'autre.

Un `Versus` peut aussi être construit à partir de deux distributions déjà calculées : `new Versus($first, $second)`.

## Dés intransitifs

```php
public function duels(array $dice, RoundingMode $rounding = RoundingMode::NegativeInfinity): Duels
```

Plusieurs expressions nommées, lancées deux à deux. Un dé peut en battre un deuxième qui en bat un troisième qui bat le
premier : A (2, 2, 4, 4, 9, 9) bat B (1, 1, 6, 6, 8, 8), B bat C (3, 3, 5, 5, 7, 7) et C bat A, chaque fois dans 20
jets sur 36, bien que les trois aient une moyenne de 5. Le meilleur dé dépend alors de celui d'en face :

```php
$duels = $probabilities->duels(['A' => $dice->parse('1d{a}'), 'B' => $dice->parse('1d{b}'), 'C' => $dice->parse('1d{c}')]);

(string) $duels->versus('A', 'B')->first; // "20/36"
$duels->beats('C', 'A');                  // true
$duels->cycle();                          // ['A', 'B', 'C']
$duels->isIntransitive();                 // true
```

Un dé en bat un autre quand il fait plus haut plus souvent que plus bas ; une égalité ne compte pour aucun, comme une
demi-victoire à chacun. `cycle()` donne le plus court cycle passant par le premier dé, dans l'ordre donné, qui en fait
partie — les quatre dés d'Efron donnent `['A', 'B', 'C']`, puisque C bat aussi A —, et null quand les dés se classent.
`new Duels($distributions)` prend des distributions déjà calculées, par nom, au moins deux ; un nom inconnu est refusé
avec une `InvalidArgumentException`.
