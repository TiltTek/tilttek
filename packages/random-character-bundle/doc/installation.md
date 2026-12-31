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

The application needs the translation and the Twig parts of Symfony, and its CSRF protection once it makes sheets:

```bash
composer require symfony/translation symfony/twig-bundle
```

Then configure the bundle, import the routes and write the first rules, as the [README](../README.md#quick-start) shows.
Its rules, the system and the generator below work together as they are.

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

```yaml
# config/systems/lanterns.yaml
format: tilttek-rpg-systems/1
system:
  key: lanterns
  names: { en: Lanterns in the Dark, fr: Lanternes dans le noir }
source: { title: Lanterns in the Dark, licence: owned }
attributes:
  - { key: grit, names: { en: Grit, fr: Cran }, minimum: 1, maximum: 6 }
  - { key: wits, names: { en: Wits, fr: Esprit }, minimum: 1, maximum: 6 }
  - { key: glow, names: { en: Glow, fr: Lueur }, minimum: 1, maximum: 6 }
```

Until there is one, the application starts, and every set of rules is refused for its unknown system.

## The generators

The fields of a character draw from the lists and the generators of `tilttek/generator-bundle`, in `config/generators` by
default. When they are not in English, set `tables_locale` to the language of `tilttek_generator.locale`.

```yaml
# config/generators/lanterns.yaml
lists:
  lanterns.name:
    source: Lanterns in the Dark
    licence: owned
    entries: [Maren, Tobin, Isla, Corin]
generators:
  lanterns.name:
    locale: en
    templates: "{{ pick('lanterns.name') }}"
```

## The pages

They extend `base.html.twig`, or the `layout` you configure, and fill its blocks `title` and `body`. They are drawn with
the recipes `button` and `alert` of `phil/ux-kit-bundle`, installed once in the application:

```bash
composer require --dev symfony/ux-toolkit
composer require symfony/http-client
for recipe in button alert; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Where the Toolkit is not enabled, as in production, repeat the components subdirectory of `ux_toolkit` in
`phil_ux_kit.components.subdirectory`. The layout loads the stylesheet of the kit: its [installation guide][kit] says
how.

## The check

Before the first roll, the [command](commands.md) says what is missing, a system or a generator for example:

```bash
php bin/console tilttek:random-character:check
```

The button is then at `/characters/random/`.

## Optional packages

- `tilttek/character-sheet`: the sheets that [`CharacterTaker`](extension-points.md#make-a-sheet) makes.
- `tilttek/dice-bundle`: its dice and its limits then roll the characters too.
- `symfony/rate-limiter`: the [limit of the rolls](pages.md#the-limit).

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/installation.md
