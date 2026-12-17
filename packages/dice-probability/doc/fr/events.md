<!-- phil-dev source-sha256=f69c0c8081bf264c1e02345f7ebca8f38bd0adf3116438f69685649101076924 -->
# Événements

## `Probabilities::chance()`

```php
public function chance(Event $event, Node|Pool $dice): Chance
```

Un événement est jugé sur les faces d'un seul ensemble de dés (`4d6`, `3dF`, `5d{coin}`), sans tenir compte de leur
ordre. La probabilité est exacte et porte sur les multiensembles triés des dés : quatre dés à six faces peuvent tomber
de 126 façons sans ordre, plutôt que 1 296 jets, et chacune est pondérée par le nombre de jets qui la donnent. Les
relances sont suivies : les faces qui comptent sont celles qui restent une fois les dés relancés. Les autres
modificateurs changent les dés qui comptent. La probabilité est alors [estimée](explosions-and-estimates.md) à partir de
jets, jugés sur les dés qui comptent. C'est aussi le cas quand les multiensembles sont trop nombreux pour la limite de
travail. Une expression qui n'est pas un seul ensemble de dés est refusée avec `CannotCompute`.

Une `Chance` a sa `probability`, une `Fraction` exacte, son `estimate` et sa `margin()` quand elle est estimée, et son
`remaining`.

## Les événements

| Événement | Correspond quand |
|---|---|
| `Count::atLeastOne($faces)` | Au moins un dé montre la face, ou une valeur qui respecte le validateur |
| `Count::exactly($k, $faces)`, `Count::atLeast($k, $faces)`, `Count::atMost($k, $faces)` | Ce nombre de dés la montre |
| `new Count($validator, $comparator, $k)` | Le nombre de dés qui correspondent, comparé à `$k` |
| `OfAKind::double()`, `OfAKind::triple()`, `new OfAKind($n)` | Au moins ce nombre de dés montre la même valeur, quelle qu'elle soit |
| `new Straight()`, `new Straight($length)` | Des valeurs consécutives sont montrées : par tous les dés de l'ensemble, ou sur une suite de cette longueur ; un dé seul ne forme pas une suite |
| `new AllEqual()` | Tous les dés montrent la même valeur |
| `new AllDifferent()` | Deux dés ne montrent jamais la même valeur |
| `new AllMatch($validator)` | Tous les dés correspondent : tous au-dessus de 3 avec `new Comparison(Comparator::Greater, 3)` |
| `Distinct::exactly($k)`, `Distinct::atLeast($k)`, `Distinct::atMost($k)`, `new Distinct($comparator, $k)` | Les dés montrent ce nombre de valeurs différentes : le problème d'occupation |
| `new AnyOf($event, …)`, `new AllOf($event, …)`, `new Not($event)` | Des événements composés |

Les faces sont données par un entier (`Count::atLeastOne(1)`) ou par un validateur de `tilttek/dice` : `Comparison`,
`Range`, `Modulo`, `Composite`.

## L'exemple de référence

« Au moins un 1, ou un double de n'importe quelle valeur » : un double de 1 compte, puisqu'il montre un 1 :

```php
$oneOrDouble = new AnyOf(Count::atLeastOne(1), OfAKind::double());

(string) $probabilities->chance($oneOrDouble, $dice->parse('2d6'))->probability; // "16/36"
(string) $probabilities->chance($oneOrDouble, $dice->parse('3d6'))->probability; // "156/216"
(string) $probabilities->chance($oneOrDouble, $dice->parse('4d6'))->probability; // "1176/1296"
```

## Combien de valeurs différentes

`Distinct` compte les valeurs que montrent les dés, peu importe combien de dés montrent chacune : les cases qu'occupe
un lancer de billes. Pour ouvrir un portail, le soleil, la lune et l'étoile doivent tous être réunis en quatre lancers
d'un dé qui porte chaque symbole sur deux faces, un symbole restant acquis une fois obtenu :

```php
$symbols = new DieDefinition('symbols',
    new Face('sun', 'Sun', 1), new Face('sun-again', 'Sun', 1),
    new Face('moon', 'Moon', 2), new Face('moon-again', 'Moon', 2),
    new Face('star', 'Star', 3), new Face('star-again', 'Star', 3),
);
$portal = new Probabilities(new CustomDice($symbols))
    ->chance(Distinct::atLeast(3), new DiceRoller(customDice: new CustomDice($symbols))->parse('4d{symbols}'));

(string) $portal->probability;           // "576/1296"
(string) $portal->probability->reduced(); // "4/9": 36 of the 81 sequences of symbols
```

Sur `3d6`, une seule valeur sort dans 6 jets sur 216, deux dans 90, trois dans 120 ; toutes les faces d'un d6 en six
lancers, dans 720 sur 46 656.

## En un certain nombre de tours

`Chance::withinTurns($turns)` est la chance de réussir au moins une fois en autant d'essais indépendants, un par tour :
1 − (1 − p)ⁿ. Une rune se déchiffre sur un 5 ou un 6, un essai par tour :

```php
$rune = $probabilities->chance(Count::atLeastOne(new Comparison(Comparator::GreaterOrEqual, 5)), $dice->parse('1d6'));

(string) $rune->withinTurns(1)->probability->reduced();               // "1/3"
(string) $rune->withinTurns(2)->probability->reduced();               // "5/9"
(string) $rune->withinTurns(3)->probability->reduced();               // "19/27"
(string) $rune->withinTurns(3)->probability->complement()->reduced(); // "8/27": still to decipher after three turns
```

Les `turns` de la chance disent combien d'essais elle couvre, et se multiplient quand `withinTurns()` est rappelée. Ce
qui reste d'une explosion est pris sur les tours de la même façon. Une chance estimée garde son estimation, et sa
`margin()` est celle d'un essai multipliée par les tours : 1 − (1 − p)ⁿ s'éloigne au plus n fois plus que p. Moins
d'un tour est refusé avec une `InvalidArgumentException`.

## `Faces`

Ce qu'un événement juge : combien de dés montrent chaque valeur. `Faces::of([3, 1, 3])` compte une liste de valeurs ;
`counts`, `dice()`, `showing($value)`, `matching($validator)`, `distinct()`, `mostOfAKind()` et `longestRun()` la
lisent. Un événement de l'application implémente `Event` avec ces membres ; voir
[Points d'extension](extension-points.md).
