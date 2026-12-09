# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network, on images it draws with GD: a red
left half and a blue right half, in each format read. The tests take each bound at its last allowed value and at the
first refused one, compare every layout of 1 to 24 pixels, round and square, with every ring, to the definition of a
pixel inside a circle, read the pixels of the PNG made back, and read each refusal of the stored forms from the start
of its message. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that makes tokens

Draw a small image with GD, or keep one among the fixtures of the application, and make its token with a template of
one square of 16 pixels: the test stays fast. Give `Template::pick()` a `Random\Randomizer` built on a seeded engine,
such as `new Randomizer(new Mt19937(42))`, to draw the same images every time.

## The fuzz target

`tests/Fuzz/token-template.php` reads the stored form of a template from any JSON text: a template or `InvalidToken`,
never another error. A form written back reads back to the same form, and the layout of the template paints each
pixel of each row at most once, inside the row. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/TokenMakerBench.php` measures the layout of the largest round token, 2 048 pixels with its ring, and
a token of four squares of 140 pixels made from a portrait of 1 200 by 1 600. `composer bench` runs it.
