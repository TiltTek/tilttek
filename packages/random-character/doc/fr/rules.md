<!-- phil-dev source-sha256=528fca58762bdf34f3ae1358db3fb19a97e7c5d9044d4f1189972fb1f685de8a -->
# Règles de création

`CreationRules` dit comment un système fait un personnage au hasard : la clé des règles, la clé du système dans
`tilttek/rpg-systems`, les `Stats` qui remplissent ses attributs, et les `Field` tirés ensuite, dans l'ordre. Des règles
ont des statistiques, des champs, ou les deux.

```php
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Field;
use Tilttek\RandomCharacter\StatMethod;
use Tilttek\RandomCharacter\Stats;

$rules = new CreationRules('lanterns.wanderer', 'lanterns', new Stats(StatMethod::RolledArray, ['grit', 'wits', 'glow'], '1d4+1'), [
    Field::generated('lineage', 'lanterns.lineage'),
    Field::generated('name', 'lanterns.name.{lineage}'),
    Field::generated('traits', 'lanterns.trait', count: 2, unique: true),
    Field::rolled('age', '2d10+14'),
]);
```

Les clés des règles, des systèmes et des attributs s'écrivent comme `tilttek/rpg-systems` les écrit : de 1 à 96 lettres
ASCII minuscules, chiffres, `_`, `-` et points simples entre eux. Des règles contiennent au plus 64 champs, chaque clé
une seule fois.

## Les statistiques

`Stats` nomme les attributs qu'elles remplissent, de 1 à 32, chacun une seule fois, dans l'ordre où le personnage les
liste, et la manière :

| `StatMethod` | Écrit | Les valeurs |
|---|---|---|
| `Each` | `each` | Le lancer est fait pour chaque attribut à tour de rôle, dans l'ordre des règles : 3d6 dans l'ordre. |
| `RolledArray` | `rolled-array` | Le lancer est fait une fois par attribut, et les valeurs sont distribuées aux attributs au hasard : 4d6 en retirant le plus bas, arrangé par la chance. |
| `Array` | `array` | Les valeurs fixes, une par attribut, sont distribuées aux attributs au hasard : un tableau standard. |
| `PointBuy` | `point-buy` | Chaque attribut part de la valeur la plus basse, et un budget de points les monte un pas à la fois, chaque pas donné au hasard. |

Les deux méthodes lancées acceptent un lancer dans toute notation que lit `tilttek/dice` — `3d6`, `4d6kh3`, `1d4+1` —
conservé sous sa forme canonique, `Stats::$roll` ; elles n'acceptent aucune valeur fixe. Un tableau fixe n'accepte aucun
lancer et une valeur par attribut, chacune de -1 000 000 à 1 000 000. Des valeurs achetées n'acceptent ni l'un ni
l'autre : leur budget et leurs coûts sont décrits plus bas. Un lancer doit donner un nombre : un lancer dont la première
instruction donne un texte est refusé quand il est fait.

Les bornes appartiennent au système : un attribut de `tilttek/rpg-systems` peut avoir un minimum et un maximum, et une
valeur hors de ces bornes est refusée — quand les règles sont vérifiées pour un tableau fixe, dont chaque valeur doit
convenir à chaque attribut, et quand le personnage est tiré pour les méthodes lancées. Chaque valeur d'une table de
coûts doit aussi convenir à chaque attribut.

### Un total minimum

`each` et `rolled-array` acceptent un total minimum, pour les systèmes qui laissent un joueur écarter des lancers trop
faibles :

```php
new Stats(StatMethod::Each, ['grit', 'wits', 'glow'], '1d4+1', minimumTotal: 9);
```

Quand la somme des valeurs est plus basse, elles sont toutes relancées, jusqu'à 1 000 fois, puis le tirage échoue. La
somme est faite avant de distribuer les valeurs de `rolled-array` : une graine dont les premiers lancers suffisent donne
le même personnage avec et sans le minimum. Les bornes des attributs sont vérifiées sur les lancers gardés, pas sur ceux
qui sont écartés.

### Des points à dépenser

`PointBuy` tient un budget et le coût total de chaque valeur, compté depuis zéro et non depuis la valeur d'avant :

```php
use Tilttek\RandomCharacter\PointBuy;

$pointBuy = new PointBuy(10, [1 => 0, 2 => 1, 3 => 2, 4 => 4, 5 => 7]);
$stats = new Stats(StatMethod::PointBuy, ['grit', 'wits', 'glow'], pointBuy: $pointBuy);
```

- La table donne de 2 à 64 valeurs sans trou, dont les coûts ne baissent jamais. Le budget, les valeurs et les coûts vont
  de -1 000 000 à 1 000 000 : un coût négatif rend des points pour une valeur basse.
- Le budget paie au moins la valeur la plus basse pour chaque attribut.
- Tant qu'un pas peut être payé, un attribut parmi ceux qui peuvent le prendre monte, choisi au hasard.

**Il peut rester des points** : le pas suivant en coûte 2, et il en reste 1. Dites-le au joueur : `left()` les donne, et
`spent()` donne ce que les valeurs coûtent. Les deux servent aussi à vérifier un personnage changé à la main : `left()`
passe sous zéro quand il coûte trop cher, et une valeur que la table ne donne pas lève une `InvalidRules`.

```php
$pointBuy->left($character->stats);     // 1
```

La table des coûts d'un jeu publié appartient à ses règles : ce paquet n'en fournit aucune.

## Les champs

Un `Field` est une valeur du personnage en plus de ses attributs, sous une clé formée d'une lettre ASCII minuscule suivie
d'au plus 63 lettres minuscules, chiffres ou `_`. Il donne une valeur, ou une liste de 2 à 16 quand son `count` en
demande davantage.

- `Field::generated($key, $generator, $count = 1, $unique = false)` tire d'un générateur de `tilttek/generator`. Un
  résultat est un texte, ou un tableau pour un générateur qui donne des résultats structurés ; plusieurs résultats forment
  une liste. Un champ unique demande au générateur des résultats différents, et le tirage échoue quand il en trouve trop
  peu.
- `Field::rolled($key, $notation, $count = 1)` lance des dés : un lancer est un entier, plusieurs forment une liste
  d'entiers.

### Générateurs nommés par des champs précédents

Le nom du générateur d'un champ peut contenir des marqueurs, chacun remplacé par la valeur d'un champ précédent quand le
personnage est tiré :

| Marqueur | Lit |
|---|---|
| `{lineage}` | La valeur du champ `lineage` : un texte, ou un entier écrit en chiffres. |
| `{lineage.key}` | La valeur `key` du résultat structuré que le champ `lineage` a tiré. |

`names.{lineage}` tire de `names.river` quand la lignée est sortie `river`. Un marqueur nomme un champ qui précède celui
qui le contient, et un champ qui donne une seule valeur ; tout autre cas est refusé à la construction des règles. Une
fois remplacé, le nom doit être celui d'un générateur — lettres, chiffres, `_` et `-` en parties jointes par des
points — et d'un générateur du catalogue ; une valeur qui ne donne aucun texte, qui contient une espace ou qui nomme un
générateur inexistant fait échouer le tirage. Écrivez le générateur qu'un marqueur lit de sorte qu'il donne des clés,
`river`, ou des résultats structurés avec une clé, plutôt que le texte qu'un joueur lit.

## Le catalogue

`RulesCatalogue` contient jusqu'à 1 000 jeux de règles par clé, chaque clé une seule fois : `get()`, `has()`, `all()` dans
l'ordre donné, et `forSystem()` pour les règles d'un système. C'est une valeur immuable que les requêtes partagent.
