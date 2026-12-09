# Making a token

A token is made in three steps: the application frames the crop, a template says the shape, the ring and the size,
and `TokenMaker` makes the PNG.

## The framing

`TokenMaker::dimensions()` reads the width and the height of an image from its header, without decoding it, and
refuses an image that is empty, heavier than 20 MiB, not a PNG, a JPEG, a GIF or a WebP, more than 8 192 pixels a
side or more than 16 777 216 pixels in all. A `Crop` is the square of that image the token keeps, in pixels of the
source:

```php
$dimensions = $maker->dimensions($image);

$crop = Crop::centred($dimensions);   // the largest square, in the middle
$crop = $crop->zoom(200);             // the art twice as large, around the centre of the crop
$crop = $crop->moveBy(-30, 15);       // dragged 30 pixels left and 15 down
$crop = $crop->flipped();             // the art facing the other way
```

`zoom()` takes 10 to 1 000 percent. The square never grows past the shorter side of the image nor shrinks under one
pixel, and a crop moved or zoomed past an edge is stopped at it: a crop always lies inside its image. A crop built
with `new Crop($x, $y, $side, $dimensions)` outside its image is refused. The screen that drags and zooms is the
application's; it gives the library the pixels of the source the pointer moved by.

Mirroring lets a sheet of tokens face the same way, the way the art was drawn: a portrait looking left is flipped so
that every token of the party looks right.

## The mask and the ring

A `Template` says the `Shape` — `Shape::Circle` cuts the art round, `Shape::Square` keeps the whole square — and the
`Ring` around it: a `Colour` written `#rrggbb` and a width of 1 to 20 percent of the side of the token, at least one
pixel, so that the same template gives the same ring at every size. A distinct colour for each team lets the players
tell their tokens apart once they are cut.

`Layout` is what is painted over the art, row by row: `rows()` gives, from the top, the `Span`s of each row — the
columns from `from` to `to`, both included, and their `Paint`, `Paint::Clear` outside the shape or `Paint::Ring`.
Each pixel is decided in whole numbers by its centre: a pixel belongs to a round token when its centre lies inside the
circle, so the same side always gives the same pixels. A square token clears nothing.

```php
$layout = Layout::of(140, Shape::Circle, ringWidth: 7);

foreach ($layout->rows() as $y => $spans) {
    foreach ($spans as $span) {
        // paint the columns $span->from to $span->to of row $y
    }
}
```

`Template::layout()` gives the layout of a token made from the template.

## The PNG

```php
$png = $maker->make($image, $crop, $template, pixelsPerSquare: 140);
```

The token is the squares of the template times the pixels of a square, 16 to 512 pixels a square: the size of a
square of the map, as `tilttek/grid` draws it. The square cropped is scaled to that side, mirrored when the crop says
so, cleared outside its shape and framed by its ring; the PNG keeps the transparency of the image and of the corners.
`make()` refuses an image whose dimensions are not those the crop was framed in, and a damaged image.
