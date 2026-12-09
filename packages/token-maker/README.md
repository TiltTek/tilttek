# tilttek/token-maker

**Make virtual tabletop tokens from an image: cropped, masked round with a coloured ring, exported at the size of a
map square, and reusable as templates.**

tilttek/token-maker is a plain PHP library for the tables that play on a virtual map. A player gives the portrait of a
character; the application frames the part of it the token shows, the way it is dragged and zoomed, and the library
makes the PNG of the token: the square kept, scaled to the squares of the map it covers, mirrored to face the way the
other tokens face, cut round or left square, and framed by the coloured ring that tells one team from the other. A
template keeps all of it to reuse, with a set of images a token placed from it draws one of, so that the ten goblins
of an encounter do not all wear the same face.

- **A crop dragged and zoomed**: the largest square in the middle to start from, moved and zoomed in whole pixels of
  the source, always inside the image.
- **Mirrored art**: the crop says when the art faces the other way.
- **A round mask and a coloured ring**: decided pixel by pixel in whole numbers, the same pixels for the same side.
- **Exported at the size of a map square**: 1 to 4 squares a side, 16 to 512 pixels a square, a PNG with its
  transparency.
- **Reusable templates**: a name, a shape, a ring, the squares covered, up to 100 images drawn at random.
- **Checked stored forms**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Bounded input**: 20 MiB, 8 192 pixels a side and 16 777 216 pixels at most, measured before the image is decoded.
- **Worker-safe**: immutable values, a stateless maker and codec.

## Status

| Part | State |
|---|---|
| `Crop`, `Dimensions`: the framing | Implemented and tested |
| `Layout`, `Span`, `Paint`, `Shape`, `Ring`, `Colour`: the mask and the ring | Implemented and tested |
| `Template`: the reusable token and its set of images | Implemented and tested |
| `TemplateCodec`: the stored forms | Implemented and tested, fuzzed |
| `TokenMaker`: the PNG, with GD | Implemented and tested |
| The bundle: the framing screen, the store of templates, the sheet of tokens | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Making a token](doc/tokens.md) | The crop, the mask and the ring, the PNG. |
| [Templates](doc/templates.md) | Reusable tokens, the set of images, the stored forms. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/token-maker
```

```php
use Random\Randomizer;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Crop;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Template;
use Tilttek\TokenMaker\TokenMaker;

$maker = new TokenMaker();
$image = file_get_contents('portrait.png');

$crop = Crop::centred($maker->dimensions($image))->zoom(150)->moveBy(0, -40);
$template = new Template('Party', ring: new Ring(Colour::fromHex('#2255cc'), 6));

file_put_contents('token.png', $maker->make($image, $crop, $template, pixelsPerSquare: 140));

$goblins = new Template('Goblin', squares: 1, images: ['goblin-1.png', 'goblin-2.png', 'goblin-3.png']);
$art = $goblins->pick(new Randomizer());
```

## Requirements

PHP 8.5 or later with `ext-gd`, built with PNG support, and JPEG, GIF and WebP support for those formats.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
