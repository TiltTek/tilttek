<!-- phil-dev source-sha256=1b3720a76d392a13b170920e3df6300bd7893988970d21e5e6867a881927cc77 -->
# Les recettes

## Les peintures

Une `Paint` est une peinture telle que son fabricant la vend : le fabricant, la gamme et le nom, chacun de 100 octets
au plus, et, si le membre en donne un, un échantillon de couleur sous la forme `#` et six chiffres hexadécimaux.

```php
$bone = new Paint('Maker', 'Base', 'Bone White', '#E8DCC0');
```

La bibliothèque ne fournit aucun catalogue : les membres saisissent les peintures dont ils se servent. Deux peintures
sont la même quand leurs fabricant, gamme et nom concordent, sans égard à la casse ni aux espaces autour, dans tout
alphabet : « Écarlate » et « ÉCARLATE » sont une seule peinture (`isSameAs()`, `$key`). Un accent compte toujours :
« Ecarlate » en est une autre. Selon l'appareil, « é » se saisit en un caractère, ou en un « e » suivi de son accent :
la bibliothèque garde les noms, et tout autre texte, sous la forme composée (NFC), et les deux sont donc la même
peinture. Seule `Photo::$location` est gardée telle quelle, puisqu'elle désigne un fichier. Deux peintures de fabricants
différents ne sont jamais la même, si proches que soient leurs couleurs : l'échantillon s'affiche, il ne se compare
jamais. Un membre peut quand même dire que deux noms sont un seul pot : voir [Un pot renommé](#un-pot-renommé).

## Les étapes

Une `Step` pose une peinture, ou un mélange, selon une `Technique` — `Primer` (sous-couche), `BaseCoat` (aplat), `Wash`
(lavis), `Drybrush` (brossage à sec), `Layer` (couches successives), `Highlight` (éclaircissement), `Glaze` (glacis) ou
`Varnish` (vernis) — et dit quoi faire en 2 000 octets au plus, sur une ligne ou plusieurs. Les sauts de ligne qu'envoie
un navigateur (`\r\n`) sont gardés comme `\n` ; un gabarit les montre avec `nl2br` ou `white-space: pre-line`. Elle peut
nommer son outil, et jusqu'à cinq variantes : d'autres peintures ou mélanges que son auteur a essayés pour l'étape et
dont il se porte garant. Une étape nomme chaque peinture ou mélange une fois, ses variantes comprises.

```php
new Step(Technique::Wash, $sepia, 'Into the recesses, then let it dry.', tool: 'Size 2 brush', alternatives: [$brownInk]);
new Step(Technique::Varnish, $matt, "Wait a full day.\nTwo light coats, never on a humid one.");
```

## Les mélanges

Un `Mix` prend la place de la peinture d'une étape, ou d'une variante : de deux à cinq peintures, chacune une fois, avec
sa part de 1 à 100, une si rien n'est dit. Les parts sont de même taille, quelle que soit la mesure du membre : des
gouttes, des pinceaux pleins.

```php
$shade = new Mix([new Part($bone, 2), new Part($sepia)]); // two parts of bone for one of sepia
new Step(Technique::Layer, $shade, 'The raised edges, wet on dry.', alternatives: [$paleBrown]);
```

L'ordre ne compte pas, et seule la proportion compte : 2 pour 1 et 4 pour 2 sont le même mélange (`$key`). Un médium
vendu en pot est une peinture comme une autre ; l'eau va dans l'instruction. `Step::choices()` donne la peinture ou le
mélange de l'étape, puis ses variantes ; `Step::paints()` donne chaque peinture qu'ils nomment, une fois.

## Les photos

Une étape peut porter une `Photo` : là où l'application garde l'image (une clé de son stockage ou une adresse), qui
l'a prise, et ce qu'elle montre, en mots. La bibliothèque ne garde jamais l'image. Le crédit et la description sont
obligatoires : une recette partagée montre le travail de quelqu'un, et la description est le texte de remplacement de
l'image.

## Les recettes

Une `Recipe` a un identifiant, un auteur, un nom, de 1 à 50 étapes dans l'ordre où on les peint et, si l'auteur le
dit, son sujet : l'os, une armure rouillée, une cape. `write()` garde une nouvelle recette ; un auteur en garde 1 000
au plus.

```php
$recipes->write(new Recipe('bone', 'member-ana', 'Old bone', [$base, $wash], 'Skeletons'));
```

`revise()` remplace le nom, les étapes et le sujet. L'auteur passe la révision qu'il a lue : si la recette a été
enregistrée depuis, le magasin refuse avec `RecipeConflict`, pour que deux révisions faites en même temps ne s'écrasent
jamais.

## Le partage

Une recette appartient à son auteur : un autre membre ne la voit pas, et la demander donne `RecipeNotFound`, comme pour
une recette qui n'existe pas. `share()` la montre aux autres membres, ou la cache de nouveau. Seul l'auteur révise,
partage ou retire une recette.

Une chose se voit du dehors : écrire ou adapter une recette sous un identifiant déjà pris donne `RecipeConflict`, même
quand la recette qui le porte est privée. Que l'application tire les identifiants au hasard, jamais du nom de la recette
ni de ce que saisit un membre : un conflit ne dit alors rien, et l'identifiant d'une recette retirée n'est pas repris
par une autre.

## L'adaptation

`adapt()` copie une recette que le membre peut voir en une nouvelle recette privée, à lui. La copie garde une
`Origin` : l'identifiant de l'originale et son auteur. Elle laisse les photos derrière, puisqu'elles montrent le
travail de l'auteur de l'originale. `adaptations()` liste les adaptations d'une recette que le membre peut voir.
`remove()` oublie une recette ; ses adaptations gardent leur origine, et donc son crédit. Elles
restent celles de son auteur : quand un autre membre reprend l'identifiant, `adaptations()` ne les liste pas sous la
nouvelle recette.

## L'étagère

Un membre garde sur son étagère les peintures qu'il possède : `addPaint()`, `removePaint()` et `shelf()`. Ajouter une
peinture déjà là la remplace, son échantillon compris. Une étagère tient 2 000 peintures au plus. L'étagère est
privée : l'application la demande pour le membre connecté.

`missing()` liste les peintures qui manquent à un membre pour peindre une recette qu'il peut voir, dans l'ordre de ses
étapes et chacune une fois : une étape est couverte quand le membre possède sa peinture, toutes les peintures de son
mélange, ou l'une de ses variantes. Sinon, sa peinture manque, ou, de son mélange, les peintures que le membre ne
possède pas.

```php
$recipes->missing('bone', 'member-bob'); // the paints to buy, step by step
```

## Le rachat

`markLow()` marque une peinture de l'étagère presque vide, et enlève la marque une fois le pot remplacé ; `addPaint()`
laisse la marque telle quelle. `lowPaints()` liste les peintures marquées, et `toBuyAgain()` celles à racheter : un pot
que le membre possède aussi sous un autre nom, avec assez de peinture, n'y est pas. Une peinture presque vide reste
possédée : `missing()` ne la liste pas.

```php
$recipes->markLow('member-bob', $bone);
$recipes->toBuyAgain('member-bob'); // [$bone]
$recipes->markLow('member-bob', $bone, false); // bought
```

## Un pot renommé

Quand un fabricant renomme sa marque ou une gamme, le pot sur l'étagère et la peinture d'une nouvelle recette ont deux
noms, et la peinture semble manquer. Le membre déclare que c'est le même pot :

```php
$recipes->declareSamePot('member-bob', new SamePot(
    new Paint('Old brand', 'Base', 'Bone White'),
    new Paint('New brand', 'Base', 'Bone White'),
));
```

`missing()` et `toBuyAgain()` prennent alors les deux noms pour un seul pot, listé une fois. Les noms s'enchaînent : si
A est B et que B est C, A est C. `samePots()` liste les paires, et `forgetSamePot()` en retire une. La bibliothèque n'en
déclare aucune elle-même, et une déclaration ne vaut que pour le membre qui l'a faite : elle ne change aucune recette,
et personne d'autre ne la voit. Un membre déclare 2 000 paires au plus. C'est pour un seul pot à deux noms, pas pour
deux peintures qui se ressemblent : celles-là sont des variantes, dont l'auteur d'une recette se porte garant.

## Les données d'un membre

`recipes($member, $member)`, `shelf($member)`, `lowPaints($member)` et `samePots($member)` donnent tout ce que la
bibliothèque garde d'un membre, pour un export. Pour l'effacer, appelez `remove()` sur chacune de ces recettes,
`removePaint()` sur chaque peinture de l'étagère et `forgetSamePot()` sur chacune de ces paires, et supprimez les images
du stockage de l'application : la bibliothèque sait seulement où elles sont.

L'identifiant du membre reste comme `Origin` des recettes que d'autres ont adaptées des siennes. Demandez à la personne
qui part si ce crédit reste ou devient anonyme et, dans le second cas, appelez `anonymizeCredit()`, une fois ses recettes
retirées :

```php
$recipes->anonymizeCredit('member-ana');
```

L'`Origin` de ces recettes ne nomme alors ni l'auteur ni l'originale, qui ramènerait à lui : `isAnonymous()` est vrai, et
l'application affiche « adaptée d'un membre anonyme ». C'est sans retour, et chaque recette avance d'une révision : un
membre qui révisait la sienne à ce moment est invité à la recharger. Dans les deux cas, donnez à la bibliothèque un
identifiant qui ne dit rien de la personne, jamais un nom.
