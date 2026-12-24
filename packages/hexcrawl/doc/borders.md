# Borders

## The stones of a border

`Border\Border` is the border of a realm: straight sides from stone to stone, the last joined to the first. It takes 3 to
1 000 stones, each at most 1 024 from the origin on every axis; the first may be given again at the end. Two stones in a
row on the same hexagon are refused.

## A border that crosses itself

Two stones given in the wrong order make a border that crosses itself. `crossings()` lists the places where two sides
that do not follow each other cross or touch, each a `Border\BorderCrossing` with the index of the stone each side starts
from and the nearest hexagon.

```php
$border = new Border([new Axial(0, 0), new Axial(4, 4), new Axial(0, 4), new Axial(4, 0)]);
$border->crossings();   // sides 0 and 2, at (2, 2): stones 1 to 3 are out of order
```

When two sides overlap, the hexagon is the first end they share. A stone used twice gives one entry for each pair of
sides that meet there. A side that turns straight back over the one before it is not reported.

## The side a place lies on

`sideOf()` gives `Side::Inside`, `Side::OnBorder` when the border passes through the centre of the hexagon, or
`Side::Outside`. On a border that crosses itself, the answer follows the even-odd rule: a part walked round twice is
outside. Read `crossings()` first.

## A village on a frontier

`Border\Frontier::realmsAt()` gives the names of the realms whose borders all pass through a place: none when fewer than
two do, or when the place is inside a realm. Which one collects the toll stays with the game master.

```php
Frontier::realmsAt(new Axial(4, 2), ['west' => $west, 'east' => $east]);   // ['west', 'east']
Frontier::realmsAt(new Axial(5, 2), ['west' => $west, 'east' => $east]);   // []: inside the east
```
