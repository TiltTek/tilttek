# Installation

```bash
composer require tilttek/cosplay-contest-bundle
```

Register the bundle, name your services and import the routes, as the [README](../README.md) shows. The application
needs DoctrineBundle, and the clock, form, validator, CSRF, translation, security and Twig parts of Symfony. Then make
the tables:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## The pages

They extend `base.html.twig`, or the `layout` you configure, and fill its blocks `title` and `body`. They are built of
three recipes of `phil/ux-kit-bundle`, which the Symfony UX Toolkit copies into the application:

```bash
composer require --dev symfony/ux-toolkit

for recipe in alert button celebration; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

They are found under the components subdirectory of the `ux_toolkit` configuration; where the Toolkit is not enabled, as
in production, repeat it in `phil_ux_kit.components.subdirectory`.

## Optional packages

- `phil/privacy-bundle`: the export and the erasure of a member; the bundle joins them by itself.
- `symfony/mime`: needed as soon as `music_library` is set, to check the type of the files.
