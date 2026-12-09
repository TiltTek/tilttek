# Templates

A `Template` is a token to reuse: its name, its shape, its ring or none, the squares of the map it covers, and the set
of images a token placed from it draws one of.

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

| Value | Bounds |
|---|---|
| The name | 1 to 100 bytes of UTF-8 text, not blank, without control characters. |
| The squares | 1 to 4 a side: medium, large, huge, gargantuan. |
| The images | 0 to 100, each 1 to 255 bytes of UTF-8 text without control characters, never twice. |

An image is the identifier or the address the application keeps it under; the library never reads it. `pick()` takes
the `Random\Randomizer` the application gives, so that a test, or a table that replays an encounter, draws the same
images from the same seed. A template without images gives null: each token then comes with its own art.

## The stored forms

`TemplateCodec` writes a template to plain values for JSON or a database column, and reads them back:

```php
$codec = new TemplateCodec();

$stored = $codec->toArray($goblin);
// ['version' => 1, 'name' => 'Goblin', 'shape' => 'circle',
//  'ring' => ['colour' => '#cc2200', 'percent' => 8], 'squares' => 1,
//  'images' => ['goblin-1.png', 'goblin-2.png', 'goblin-3.png']]

$goblin = $codec->fromArray($stored);
```

`fromArray()` reads version 1. Every key is required, and an unknown key is refused; a value of another type, or out
of its bounds, is refused with its place: `template.ring.percent: a whole number is expected.` A ring is `null` or an
object of its colour and its percent. A colour is written back in lower case.
