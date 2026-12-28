# Installation

```bash
composer require tilttek/random-character-bundle
```

Register the bundles that Symfony Flex did not:

```php
// config/bundles.php
Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GeneratorBundle\TilttekGeneratorBundle::class => ['all' => true],
Tilttek\RandomCharacterBundle\TilttekRandomCharacterBundle::class => ['all' => true],
```

Then import the routes and write the first rules, as the [README](../README.md) shows. The application needs the
translation and the Twig parts of Symfony, and its CSRF protection once it makes sheets.

## The game systems

The rules fill the attributes of a system of `tilttek/rpg-systems`. Give the systems of the application as a service of
the class `Systems`:

```yaml
# config/services.yaml
services:
    Tilttek\RpgSystems\Format\SystemReader: ~
    Tilttek\RpgSystems\Systems:
        factory: ['@Tilttek\RpgSystems\Format\SystemReader', 'load']
        arguments: ['%kernel.project_dir%/config/systems/lanterns.yaml']
```

Until there is one, the application starts, and every set of rules is refused for its unknown system.

## The generators

The fields of a character draw from the lists and the generators of `tilttek/generator-bundle`, in `config/generators` by
default. When they are not in English, set `tables_locale` to the language of `tilttek_generator.locale`.

## The pages

They extend `base.html.twig`, or the `layout` you configure, and fill its blocks `title` and `body`. They are drawn with
the recipes `button` and `alert` of `phil/ux-kit-bundle`, installed once in the application:

```bash
composer require --dev symfony/ux-toolkit
php bin/console ux:install button alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Where the Toolkit is not enabled, as in production, repeat the components subdirectory of `ux_toolkit` in
`phil_ux_kit.components.subdirectory`. The layout loads the stylesheet of the kit: its [installation guide][kit] says
how.

## Optional packages

- `tilttek/character-sheet`: the sheets that [`CharacterTaker`](extension-points.md#make-a-sheet) makes.
- `tilttek/dice-bundle`: its dice and its limits then roll the characters too.
- `symfony/rate-limiter`: the [limit of the rolls](pages.md#the-limit).

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/installation.md
