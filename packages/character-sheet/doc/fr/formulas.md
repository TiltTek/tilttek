<!-- phil-dev source-sha256=c053f9c22580191443b2f9d17b145d7af31cb6c3bf4804c1e90f2f64e56b03a8 -->
# Formules

Une `Formula` est une expression en nombres entiers des règles d'un système. `Formula::parse()` en lit une, et
`SheetRules` lit celle de chaque valeur dérivée.

## Ce que contient une formule

| Élément | Écriture | Valeur |
|---|---|---|
| Un nombre | `10`, `007` | un nombre entier de 0 à 1 000 000 |
| Un nom | `str`, `dex_mod`, `level`, `gear.armour` | la valeur de ce nom : une lettre minuscule ou `_`, puis des lettres minuscules, des chiffres ou `_`, avec une partie facultative après un `.` |
| Addition, soustraction | `a + b`, `a - b` | de gauche à droite |
| Multiplication, division | `a * b`, `a / b` | de gauche à droite, avant l'addition et la soustraction ; la division arrondit à l'entier inférieur |
| Un signe | `-a` | avant tout le reste |
| Parenthèses | `(a + b) * c` | |
| `abs(a)` | | la valeur sans son signe |
| `min(a, b, …)`, `max(a, b, …)` | 2 à 8 arguments | la plus basse ou la plus haute |
| `clamp(a, low, high)` | | `a` maintenu entre `low` et `high`, refusé quand `low` dépasse `high` |

Des espaces et des tabulations séparent les éléments n'importe où ; tout autre caractère est refusé, avec sa position.

La division arrondit à l'entier inférieur, comme comptent les modificateurs de la plupart des systèmes : `(9 - 10) / 2`
vaut -1, `(15 - 10) / 2` vaut 2. Une division par zéro est refusée quand elle est calculée.

Une formule ne contient ni boucle, ni condition, ni appel hors de ces quatre fonctions : elle se termine toujours, en
un nombre d'étapes borné par sa longueur.

## Bornes

| Borne | Valeur |
|---|---|
| Longueur | 256 octets |
| Imbrication des parenthèses, des appels et des signes | 16 niveaux |
| Nombres et noms | 64 |
| Un nombre écrit | 1 000 000 |
| Une valeur lue ou atteinte à n'importe quelle étape | -1 000 000 000 000 à 1 000 000 000 000 |

Une valeur au-delà de la dernière borne — lue d'un nom, ou atteinte par une addition, une soustraction ou une
multiplication — est refusée, jamais ramenée dans l'intervalle ni changée en nombre à virgule.

## Calcul

`Formula::evaluate()` reçoit la valeur de chaque nom qu'elle lit et donne le résultat. `Formula::$names` liste les noms
qu'elle lit, chacun une fois, dans l'ordre de leur première apparition ; `SheetRules` les vérifie contre le niveau, les
attributs du système, les valeurs dérivées et l'équipement.

## Texte canonique

`Formula::canonical()` réécrit la formule sans espaces ni zéros de tête, avec seulement les parenthèses qui gardent ses
étapes : `( str - 10 ) / 2` devient `(str-10)/2`, `(a - b) - c` devient `a-b-c`, `a - (b - c)` garde ses parenthèses.
Il n'est jamais plus long que le texte lu, et il se relit en les mêmes étapes. `Formula::$text` et la chaîne d'une
formule gardent le texte tel qu'il a été écrit.
