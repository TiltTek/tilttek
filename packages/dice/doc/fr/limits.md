<!-- phil-dev source-sha256=3ccc36435fab06276e481371ad357a2d16eb02ece6bc3ed06dec1116129faf15 -->
# Limites

`Limits` borne ce que peut demander une expression, contre les abus. Ce qui dépasse une limite est refusé par
`LimitExceeded`, jamais tronqué.

| Limite | Valeur par défaut | Vérifiée |
|---|---|---|
| `dice` | 100 | Les dés qu'un lot lance ou énumère et les éléments qu'il tire des listes de textes, avant les relances et les explosions, à l'analyse et au lancer — chaque branche comptée à l'analyse, la branche retenue au lancer, ce que répète `repeat()` une fois pour chaque passage ; un nombre lancé d'abord est compté une fois lancé |
| `sides` | 1000 | Les faces de chaque dé numéroté et celles d'un dé sur un intervalle, aux mêmes moments ; des faces lancées d'abord une fois lancées |
| `explosions` | 100 | Les explosions d'un lancer, de toute sorte, et les dés des dés tous identiques, sur tout le lot, à mesure qu'elles se produisent |
| `expressions` | 10 | Les instructions d'un lot |
| `length` | 256 | Les caractères d'une entrée, avant son analyse |
| `rerolls` | 100 | Les relances d'un lancer — répétées, uniques ou de dés uniques —, sur tout le lot, à mesure qu'elles se produisent |
| `repetitions` | 100 | Les répétitions de `repeat()`, sur tout le lot — celles d'un `repeat()` dans un `repeat()` une fois pour chaque passage —, à l'analyse et à mesure qu'elles se produisent ; un nombre lancé d'abord est compté une fois lancé |
| `text` | 4096 | Les caractères d'un texte que donne une phrase, une fois ses marqueurs remplacés |
| `reused` | 1000 | Les dés et les éléments qu'un lancer reprend sans les relancer, sur tout le lot, à mesure qu'ils sont repris et avant d'être copiés : les dés qui comptent derrière `@`, `@n`, `b[…]` et `m[…]`, les totaux d'un groupe `{…}`, les éléments d'une liste lue par `$n` |

Le nombre de dés qui comptent n'est connu qu'une fois les dés lancés : `reused` est donc vérifiée au lancer, pas à
l'analyse. Un ensemble dont aucun dé ne compte vaut 1 ; un nombre, un texte ou un seul élément (`$1[0]`) repris ne
coûte rien.

Chaque limite vaut au moins 1. Un nombre qui dépasse la plage d'un entier est pris comme le plus grand entier, et
refusé. Passez les mêmes `Limits` à l'analyseur et au lanceur — `DiceRoller` le fait — pour qu'un lot construit dans le
code soit tenu aux mêmes bornes qu'un lot tapé par une personne.
