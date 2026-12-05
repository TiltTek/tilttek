<!-- phil-dev source-sha256=39cda9e434a462cb158539c220fc503bafa2c57ddfc79b28be7735fade96d0b2 -->
# Fiches de personnage

`CharacterSheet\SheetFiller` remplit une nouvelle fiche de `tilttek/character-sheet` avec un personnage tiré : ses
valeurs d'attributs comme attributs de la fiche, son champ de nom comme nom. L'intégration est facultative : ce paquet
ne fait que suggérer `tilttek/character-sheet`, et une application qui veut la classe l'installe.

```sh
composer require tilttek/character-sheet
```

## Remplir une fiche

`SheetFiller` prend le service `CharacterSheets` de l'application, qui connaît les règles de fiche de chaque système.
`create()` crée la fiche du personnage sous l'identifiant et pour le propriétaire donnés :

```php
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;

$filler = new SheetFiller($sheets);                     // the CharacterSheets service of tilttek/character-sheet

$character = $roller->roll($rules);                     // stats str, dex and con, a field "name"
$sheet = $filler->create($character, 'sheet-1', 'member-1', level: 1, defaults: ['luck' => 0]);
$sheet->name;                                           // the name rolled
```

- **Le système.** La fiche est du système du personnage ; `CharacterSheets` lève `SheetNotFound` quand il ne connaît
  aucune règle de fiche pour lui.
- **Les attributs.** Une fiche veut une valeur pour chaque attribut de son système. Les règles de création peuvent n'en
  remplir que certains : les autres viennent de `defaults`, et une valeur qu'a le personnage l'emporte sur sa valeur par
  défaut. Un attribut manquant, un attribut hors du système ou une valeur au-delà des bornes du système lève
  `SheetRefused`, comme `CharacterSheets::create()` : la fiche applique les bornes que les modifications à la main du
  personnage n'ont pas vérifiées.
- **Le nom.** Le nom donné l'emporte. Sans lui, le texte du champ `name` nomme la fiche ; un autre champ se donne au
  constructeur : `new SheetFiller($sheets, 'title')`. Un personnage sans ce champ, ou dont le champ n'est pas un texte —
  une liste, un nombre, rien —, lève `InvalidEdit`.
- **Le niveau.** 1 sauf s'il est donné, dans la limite du niveau le plus haut des règles.

La fiche ne garde rien du tirage : la graine, les attributions et ce qui a été modifié à la main restent avec le
`RandomCharacter`, que l'application garde à côté de la fiche si elle le veut. Les autres champs — une lignée, un
trait — vont où l'application le veut, par exemple dans les champs d'une campagne sur la fiche.

`SheetFiller` ne garde aucun état entre les appels : une seule instance sert toutes les requêtes.
