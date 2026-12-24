<!-- phil-dev source-sha256=9a4b6bdaf0288aa4cbb5e423195e4d634f5b7ba4fc4d7a6a897c07d916df3fab -->
# Frontières

## Les bornes d'une frontière

`Border\Border` est la frontière d'un royaume : des côtés droits de borne en borne, la dernière jointe à la première. Elle
prend de 3 à 1 000 bornes, chacune à au plus 1 024 de l'origine sur chaque axe ; la première peut être donnée de nouveau
à la fin. Deux bornes de suite sur le même hexagone sont refusées.

## Une frontière qui se croise

Deux bornes données dans le mauvais ordre font une frontière qui se croise. `crossings()` liste les endroits où deux côtés
qui ne se suivent pas se croisent ou se touchent, chacun un `Border\BorderCrossing` avec le rang de la borne d'où part
chaque côté et l'hexagone le plus proche.

```php
$border = new Border([new Axial(0, 0), new Axial(4, 4), new Axial(0, 4), new Axial(4, 0)]);
$border->crossings();   // sides 0 and 2, at (2, 2): stones 1 to 3 are out of order
```

Quand deux côtés se superposent, l'hexagone est le premier bout qu'ils partagent. Une borne employée deux fois donne une
entrée pour chaque paire de côtés qui s'y rencontrent. Un côté qui revient tout droit sur le précédent n'est pas signalé.

## Le côté où se trouve un lieu

`sideOf()` donne `Side::Inside` (dedans), `Side::OnBorder` quand la frontière passe par le centre de l'hexagone, ou
`Side::Outside` (dehors). Sur une frontière qui se croise, la réponse suit la règle pair-impair : une partie dont on fait
deux fois le tour est dehors. Lisez d'abord `crossings()`.

## Un village frontalier

`Border\Frontier::realmsAt()` donne les noms des royaumes dont la frontière passe par un lieu : aucun quand il y en a
moins de deux, ou quand le lieu est à l'intérieur d'un royaume. Qui perçoit le péage reste au choix du meneur de jeu.

```php
Frontier::realmsAt(new Axial(4, 2), ['west' => $west, 'east' => $east]);   // ['west', 'east']
Frontier::realmsAt(new Axial(5, 2), ['west' => $west, 'east' => $east]);   // []: inside the east
```
