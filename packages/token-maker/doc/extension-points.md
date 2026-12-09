# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the templates | Keep the forms `TemplateCodec` writes, and read them back with it. |
| Keep the images | Store the files in the application, and give a template the identifier or the address of each one. |
| Frame a crop on a screen | Measure the image with `TokenMaker::dimensions()`, then turn the drags and the zooms of the pointer into `moveBy()` and `zoom()`. |
| Draw the images of a template the same way twice | Give `Template::pick()` a `Random\Randomizer` built on a seeded engine. |
| Paint a token with another library | Read `Template::layout()` and paint its spans over the scaled crop. |
| Size a token to a map of tilttek/grid | Pass the pixels of a square of the map as `pixelsPerSquare`. |
| Frame a character portrait | Use the same `Crop` with a square template without ring. |
