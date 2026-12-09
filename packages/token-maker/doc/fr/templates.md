<!-- phil-dev source-sha256=f65a7a22c055958023683f190e42381b0e17d35f4ace831ff025d68331e23f88 -->
# Modèles

Un `Template` est un jeton à réutiliser : son nom, sa forme, son anneau ou aucun, les cases de la carte qu'il couvre,
et l'ensemble d'images dont chaque jeton posé à partir de lui tire une.

```php
$goblin = new Template(
    'Goblin',
    Shape::Circle,
    new Ring(Colour::fromHex('#cc2200'), 8),
    squares: 1,
    images: ['goblin-1.png', 'goblin-2.png', 'goblin-3.png'],
);

$art = $goblin->pick(new Randomizer());   // one of the three, or null for a template without images
```

| Valeur | Bornes |
|---|---|
| Le nom | 1 à 100 octets de texte UTF-8, non vide, sans caractère de contrôle. |
| Les cases | 1 à 4 de côté : moyen, grand, très grand, gigantesque. |
| Les images | 0 à 100, chacune de 1 à 255 octets de texte UTF-8 sans caractère de contrôle, jamais deux fois. |

Une image est l'identifiant ou l'adresse sous lesquels l'application la garde ; la bibliothèque ne la lit jamais.
`pick()` prend le `Random\Randomizer` que l'application donne, pour qu'un test, ou une table qui rejoue une rencontre,
tire les mêmes images de la même graine. Un modèle sans images donne null : chaque jeton vient alors avec sa propre
image.

## Les formes stockées

`TemplateCodec` écrit un modèle en valeurs simples pour du JSON ou une colonne de base de données, et les relit :

```php
$codec = new TemplateCodec();

$stored = $codec->toArray($goblin);
// ['version' => 1, 'name' => 'Goblin', 'shape' => 'circle',
//  'ring' => ['colour' => '#cc2200', 'percent' => 8], 'squares' => 1,
//  'images' => ['goblin-1.png', 'goblin-2.png', 'goblin-3.png']]

$goblin = $codec->fromArray($stored);
```

`fromArray()` lit la version 1. Chaque clé est exigée, et une clé inconnue est refusée ; une valeur d'un autre type, ou
hors de ses bornes, est refusée avec son endroit : `template.ring.percent: a whole number is expected.` Un anneau est
`null` ou un objet de sa couleur et de son pourcentage. Une couleur est réécrite en minuscules.
