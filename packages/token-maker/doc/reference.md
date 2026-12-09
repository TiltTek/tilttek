# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `TokenMaker` | Makes the PNG of a token with GD: `dimensions()`, `make()`. |
| `Dimensions` | The width and the height of a source image; `shorter()`. |
| `Crop` | The square of the image a token keeps, mirrored or not: `centred()`, `moveBy()`, `zoom()`, `flipped()`. |
| `Template` | A reusable token: its name, shape, ring, squares and images; `side()`, `layout()`, `pick()`. |
| `TemplateCodec` | The stored form of a template: `toArray()`, `fromArray()`. |
| `Shape` | Circle, square. |
| `Ring` | The colour and the width of the ring, in percent of the side; `width()`. |
| `Colour` | An opaque colour: `fromHex()`, `hex()`. |
| `Layout` | What is painted over the art, row by row: `of()`, `rows()`. |
| `Span` | The columns of a row painted, and with what. |
| `Paint` | Cleared to transparent, or the colour of the ring. |
| `Exception\TokenMakerExceptionInterface` | Every exception of the library. |
| `Exception\InvalidToken` | A value out of its shape or its bounds. |
| `Exception\UnreadableImage` | An image the library does not read. |
