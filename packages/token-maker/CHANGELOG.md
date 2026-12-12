# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/token-maker` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-11

### Added

- `Dimensions` and `Crop`: the size of a source image, 8 192 pixels a side and 16 777 216 pixels at most; the square a
  token keeps, from the largest one in the middle, dragged and zoomed from 10 to 1 000 percent around its centre,
  stopped at the edges, mirrored to face the other way.
- `Shape`, `Ring` and `Colour`: a round or a square token; a ring of 1 to 20 percent of the side, at least one pixel,
  in a colour written `#rrggbb`.
- `Layout`, `Span` and `Paint`: what is painted over the art, row by row, every pixel decided in whole numbers by its
  centre; 2 048 pixels a side at most.
- `Template`: a reusable token — its name, shape, ring, the 1 to 4 squares it covers, up to 100 images — and
  `pick()`, which draws one of its images with the randomizer given.
- `TemplateCodec`: the versioned stored form of a template, every key checked, each refusal at its place; a fuzz
  target.
- `TokenMaker`: the image measured before it is decoded, 20 MiB at most, PNG, JPEG, GIF or WebP; the PNG of the token
  at 16 to 512 pixels a square, with its transparency; a benchmark.
- `Exception\TokenMakerExceptionInterface`, `Exception\InvalidToken` and `Exception\UnreadableImage`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
