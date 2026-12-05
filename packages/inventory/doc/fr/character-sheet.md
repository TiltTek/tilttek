<!-- phil-dev source-sha256=deff16110af1129c9a6722a188f8ec6ebb0434d7f798b92d2855b3e80618a8d0 -->
# Fiches de personnage

`CharacterSheet\SheetGear` montre à la fiche de `tilttek/character-sheet` ce que son porteur a équipé dans un
inventaire, comme des objets qui donnent aux statistiques que ses formules lisent sous `gear.<stat>`. L'intégration
est facultative : ce paquet ne fait que suggérer `tilttek/character-sheet`, et une application qui veut la classe
l'installe.

```sh
composer require tilttek/character-sheet
```

## Ce que donne chaque objet

Un objet d'inventaire ne dit rien des statistiques d'un système : l'application donne à `SheetGear` ce que chaque objet
donne une fois équipé, par la clé de l'objet dans l'inventaire puis par statistique.

```php
use Tilttek\Inventory\CharacterSheet\SheetGear;

$gear = new SheetGear([
    'mail' => ['armour' => 5, 'stealth' => -1],
    'boots' => ['stealth' => 1],
]);
```

Les bonus d'un objet gardent les bornes d'un objet de fiche — 16 statistiques au plus, chacune de -1 000 à 1 000, sous
des clés de minuscules, de chiffres et de `_` — et la clé de l'objet doit faire un identifiant une fois précédée de
`inventory.` ; sinon le constructeur lève `InvalidSheet`. Une clé mise à part sous une nouvelle — `arrows.bo` — demande
sa propre entrée.

## Mettre l'équipement sur une fiche

`onto()` donne la fiche avec un objet de fiche pour chaque objet que le porteur a équipé directement, après les objets
propres à la fiche. La fiche calculée compte alors l'équipement de l'inventaire :

```php
use Tilttek\CharacterSheet\SheetCalculator;

$sheet = $gear->onto($sheets->get('sheet-1'), $ada, $inventories->items($inventory));
new SheetCalculator()->compute($sheet, $rules)->value('defence');   // the chain mail of the inventory counted
```

- Seul un objet équipé sur le porteur compte : ni les objets des autres porteurs, ni ceux de la réserve ou des
  contenants, ni un objet dont la clé n'a aucun bonus.
- Chacun devient l'objet de fiche `inventory.` suivi de sa clé, équipé, avec son nom et sa quantité jusqu'à 10 000, le
  plus qu'un objet de fiche tient. Ce qu'il donne compte une fois, quelle que soit sa quantité.
- Les objets qu'un appel précédent a mis sur la fiche, ceux sous `inventory.`, sont remplacés : rappeler `onto()` sur la
  fiche qu'il a donnée compte l'équipement une seule fois.
- Un nom qu'un objet de fiche refuse — un nom avec une espace sans chasse, qu'un inventaire accepte — lève
  `InvalidSheet`, comme une fiche qui tiendrait plus de 500 objets.

La fiche donnée sert au calcul, jamais à la conservation : les objets restent dans l'inventaire, seul lieu où on les
déplace et les équipe. `items()` donne les objets de fiche seuls, pour une application qui construit la fiche elle-même.

`SheetGear` ne garde aucun état entre les appels : une seule instance sert toutes les requêtes.
