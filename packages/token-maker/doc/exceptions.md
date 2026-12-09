# Exceptions

Every exception of the library implements `Exception\TokenMakerExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidToken` | A colour, a ring, dimensions, a crop, a zoom, a layout, a template, a square of the map or a stored form is out of its shape or its bounds. Extends `InvalidArgumentException`. | `A ring is 1 to 20 percent of the side of the token, not 50.` |
| `Exception\UnreadableImage` | An image is empty, heavier than 20 MiB, not a PNG, a JPEG, a GIF or a WebP, larger than 8 192 pixels a side or 16 777 216 pixels, not the image the crop was framed in, or damaged. Extends `RuntimeException`. | `An image is a PNG, a JPEG, a GIF or a WebP.` |

A refusal of a stored form starts with its place, `template`, `template.ring` or `template.images[2]`, then a colon.
A text given by the caller is quoted in the message and cut to 40 bytes.
