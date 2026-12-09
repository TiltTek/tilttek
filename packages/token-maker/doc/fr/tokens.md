<!-- phil-dev source-sha256=46376db8c1bb3bafbeaafc04cfbb0fab42b5e76c2586d8c751a4c4b050f1b86c -->
# Faire un jeton

Un jeton se fait en trois temps : l'application cadre le recadrage, un modèle dit la forme, l'anneau et la taille, et
`TokenMaker` fait le PNG.

## Le cadrage

`TokenMaker::dimensions()` lit la largeur et la hauteur d'une image dans son en-tête, sans la décoder, et refuse une
image vide, plus lourde que 20 Mio, qui n'est ni un PNG, ni un JPEG, ni un GIF, ni un WebP, de plus de 8 192 pixels de
côté ou de plus de 16 777 216 pixels en tout. Un `Crop` est le carré de cette image que le jeton garde, en pixels de la
source :

```php
$dimensions = $maker->dimensions($image);

$crop = Crop::centred($dimensions);   // the largest square, in the middle
$crop = $crop->zoom(200);             // the art twice as large, around the centre of the crop
$crop = $crop->moveBy(-30, 15);       // dragged 30 pixels left and 15 down
$crop = $crop->flipped();             // the art facing the other way
```

`zoom()` prend de 10 à 1 000 pour cent. Le carré ne dépasse jamais le plus petit côté de l'image et ne descend jamais
sous un pixel, et un recadrage déplacé ou zoomé au-delà d'un bord s'y arrête : un recadrage est toujours dans son
image. Un recadrage construit par `new Crop($x, $y, $side, $dimensions)` hors de son image est refusé. L'écran qui
glisse et zoome est celui de l'application ; il donne à la bibliothèque les pixels de la source dont le pointeur s'est
déplacé.

Le retournement permet à une planche de jetons de regarder du même côté, dans le sens du dessin : un portrait qui
regarde à gauche est retourné pour que chaque jeton du groupe regarde à droite.

## Le masque et l'anneau

Un `Template` dit la `Shape` — `Shape::Circle` découpe l'image en rond, `Shape::Square` garde tout le carré — et le
`Ring` qui l'entoure : une `Colour` écrite `#rrggbb` et une largeur de 1 à 20 pour cent du côté du jeton, au moins un
pixel, pour que le même modèle donne le même anneau à toutes les tailles. Une couleur distincte par équipe permet aux
joueurs de reconnaître leurs jetons une fois découpés.

`Layout` est ce qui est peint par-dessus l'image, rangée par rangée : `rows()` donne, du haut, les `Span` de chaque
rangée — les colonnes de `from` à `to`, incluses, et leur `Paint`, `Paint::Clear` hors de la forme ou `Paint::Ring`.
Chaque pixel est décidé en nombres entiers par son centre : un pixel appartient à un jeton rond quand son centre est
dans le cercle, si bien que le même côté donne toujours les mêmes pixels. Un jeton carré n'efface rien.

```php
$layout = Layout::of(140, Shape::Circle, ringWidth: 7);

foreach ($layout->rows() as $y => $spans) {
    foreach ($spans as $span) {
        // paint the columns $span->from to $span->to of row $y
    }
}
```

`Template::layout()` donne la disposition d'un jeton fait à partir du modèle.

## Le PNG

```php
$png = $maker->make($image, $crop, $template, pixelsPerSquare: 140);
```

Le jeton fait les cases du modèle fois les pixels d'une case, de 16 à 512 pixels par case : la taille d'une case de la
carte, comme `tilttek/grid` la dessine. Le carré recadré est mis à l'échelle de ce côté, retourné quand le recadrage le
dit, effacé hors de sa forme et entouré de son anneau ; le PNG garde la transparence de l'image et des coins. `make()`
refuse une image dont les dimensions ne sont pas celles du cadrage, et une image abîmée.
