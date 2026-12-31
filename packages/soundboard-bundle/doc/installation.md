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
protection, `symfony/ux-twig-component` and `symfony/stimulus-bundle`. It installs `symfony/translation` and
`symfony/yaml`, which read the texts of its pages.

## The hub

The cues reach the players through a Mercure hub: install `symfony/mercure-bundle` and configure its hub. The bundle
pushes to the service `Symfony\Component\Mercure\HubInterface` by default; without a hub, the player says that nothing
will play, and the remote control still answers.

The topic of a table is private: the browser of a listener needs an authorization cookie the hub can read. In the
configuration of MercureBundle, under `mercure.hubs.default`:

| Key | What it needs |
|---|---|
| `public_url` | The address browsers reach the hub at, on the host of the pages or on another host of the same domain: `play.example.org` and `hub.example.org`. `localhost` and `127.0.0.1` are two domains: open the page on the one `public_url` names. |
| `jwt.secret` or `jwt.factory` | What signs the cookie; `jwt.value` or `jwt.provider` alone cannot. With `publisher` and `subscriber` in place of `jwt`, `subscriber.secret` or `subscriber.factory`. |
| `cookie_name` | Only for a hub served over plain HTTP outside debug mode: a name without the `__Secure-` prefix, the one the hub reads. |

When the cookie cannot be made, the page is drawn all the same: the player says that nothing will play, and an error in
the log gives the reason. A hub on another origin than the pages, port included, must also allow theirs in its
`cors_origins`.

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
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

The bundle finds them in the components subdirectory of the Toolkit; `kit_subdirectory` names another one.

## The services the application gives

| Service | Why |
|---|---|
| A `TableAccess`, named in `table_access` | Who the current viewer is at a table; nobody listens without it. |
| A `SoundboardRepository`, named in `repository` | Only when the soundboards are not those of `tables`. |
| A `SourceUrls`, named in `source_urls` | Only when the audio files are not served under `source_base`. |
