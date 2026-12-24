# Installation

```sh
composer require tilttek/soundboard-bundle
```

With Symfony Flex, the recipe registers the bundle and copies its configuration and its routes. Without it, register
the bundle in `config/bundles.php`:

```php
Tilttek\SoundboardBundle\TilttekSoundboardBundle::class => ['all' => true],
```

and import the routes:

```yaml
# config/routes/tilttek_soundboard.yaml
tilttek_soundboard:
    resource: '@TilttekSoundboardBundle/config/routes.php'
```

The package needs PHP 8.5 or later, Symfony 8.2.2 or later with FrameworkBundle, TwigBundle, the router and the CSRF
protection, `symfony/ux-twig-component` and `symfony/stimulus-bundle`.

## The hub

The cues reach the players through a Mercure hub: install `symfony/mercure-bundle` and configure its hub. The bundle
pushes to the service `Symfony\Component\Mercure\HubInterface` by default; without a hub, the player says that nothing
will play, and the remote control still answers.

The authorization cookie of a listener lasts an hour when the hub sets no other duration. The player asks for a
new one before each connection, as long as the `TableAccess` seats the listener at the table. A listener removed from the
table may hear it until the cookie they hold expires: to shorten that time, lower `default_cookie_lifetime` in the
configuration of MercureBundle, in seconds.

## The Stimulus controllers

The player plays nothing without its controller. With AssetMapper, the bundle adds its `assets/src` directory under the
`@tilttek/soundboard-bundle` namespace. Symfony Flex enables both controllers in `assets/controllers.json`; without it,
add them:

```json
{
    "controllers": {
        "@tilttek/soundboard-bundle": {
            "player": { "enabled": true, "fetch": "eager" },
            "remote": { "enabled": true, "fetch": "eager" }
        }
    },
    "entrypoints": []
}
```

The bundle's own layout is a bare document that loads no script. Name in `layout` a template of the application that
loads its entry point, with `importmap('app')` or the tags of Encore, and has a `title` and a `body` block.

## The CSRF protection

The token of the remote control is stateless. The field names `csrf-protection`, the script the recipe of
`symfony/stimulus-bundle` installs in `assets/controllers/csrf_protection_controller.js`: keep it, as Symfony refuses a
request without the token drawn by the script in a session where another form, a login for example, already sent one.

## The recipes of the kit

The pages are drawn with the Card and Button recipes of the PHIL UX kit, installed by the Symfony UX Toolkit:

```sh
php bin/console ux:install card button --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

The bundle finds them in the components subdirectory of the Toolkit; `kit_subdirectory` names another one.

## The services the application gives

| Service | Why |
|---|---|
| A `TableAccess`, named in `table_access` | Who the current viewer is at a table; nobody listens without it. |
| A `SoundboardRepository`, named in `repository` | Only when the soundboards are not those of `tables`. |
| A `SourceUrls`, named in `source_urls` | Only when the audio files are not served under `source_base`. |
