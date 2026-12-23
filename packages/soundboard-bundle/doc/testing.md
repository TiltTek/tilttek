# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
node --import ./tests/js/register.mjs --test 'tests/js/**/*.test.mjs'
```

The unit suite, under `tests/Unit`, runs without a kernel, a server or a network: the soundboard and its refusals, the
form of the remote control, every cue and the hidden names, the addresses of the sources, the soundboards of the
configuration, the hub and the subscriptions, and the configuration of the bundle. The functional suite, under
`tests/Functional`, boots a small application with FrameworkBundle, TwigBundle, TwigComponent and the recipes of the
PHIL UX kit, in French: it draws both pages for the game master, a player and a listener, presses the remote control
with and without JSON, and checks each refusal, a foreign origin and a forged token included. In the monorepo,
Infection holds the package at 100 % of covered mutants. The script tests, under `tests/js`, drive the player and the
remote control with stand-ins for the sounds, the hub and Stimulus.

## The fuzz target

`tests/Fuzz/soundboard-remote-order.php` splits its input into the fields of the form of the remote control: an order
or `InvalidValue`, never another error; an order that plays something names it, and a track is one a playlist can hold.
`composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## Testing an application that uses the soundboard

Give the bundle a `TableAccess` of the test that seats whom the test chooses, and a hub that keeps what is pushed to it,
as the functional suite does. A press of the remote control is a `POST` with the field `_token` set to the value the
form shows and an `Origin` header of the application: the token is stateless.
