# The player and the remote control

## The pages

| Route | Path | What it draws or does |
|---|---|---|
| `tilttek_soundboard_player` | `GET /soundboard/{table}` | The player of the table, for a listener the `TableAccess` seats at it. |
| `tilttek_soundboard_subscription` | `GET /soundboard/{table}/subscription` | A new authorization for the player, as `{"hub": …}`, for a listener still seated at the table. |
| `tilttek_soundboard_remote` | `GET /soundboard/{table}/remote` | The remote control, for the game master and the players the board lets play. |
| `tilttek_soundboard_press` | `POST /soundboard/{table}/remote` | A press of a button of the remote control. |

`{table}` is the reference of the table, `table:7`. A path that holds no reference answers 404, a viewer the
`TableAccess` does not seat 403, a table without a soundboard 404, and a listener the board does not let play opens no
remote control (403). No answer is cached: each carries the listener's subscription or token.

Both pages extend the template of `layout`, which has a `title` and a `body` block; the bundle's own is a bare HTML
document that loads no script, with which the player plays nothing: name a layout of the application. To draw them in a
page of the application instead, call the Twig functions:

```twig
{{ soundboard_player('table:7') }}
{{ soundboard_remote('table:7') }}
```

Each draws nothing for a viewer who may not see it. `soundboard_kit('Card')` names a component of the UX kit as the
application installed it.

## The player

The player is a card with a button to join the table's sound, the listener's volumes and a status. Browsers play no
sound before a gesture of the listener: until the button is pressed, the player subscribes to nothing. Without
JavaScript, it says that it needs it; without a hub, it says that nothing will play.

The volumes are a master and one per channel — music, ambience, sound effects —, range inputs from 0 to 100 with their
labels. They are the listener's own: their browser keeps them, by table, in its local storage, and they apply at once to
what is playing. A sound is heard through its channel, then through the master, as the library's `Mixer` says.

Each cue is announced in the status, a `role="status"` region: its name, the name of its first track, or "A hidden
sound". A stop says "Silence."

A sound the browser cannot read is said to have failed, and a playlist goes on with its next track. A sound the browser
blocks is said to be blocked. When the connection is lost, the player opens a new one after a second, then later and
later, up to 30 seconds: the sounds played meanwhile are missed, not played all at once. Before each
connection, the player asks `tilttek_soundboard_subscription` for a new authorization cookie, so that a game may last
longer than the cookie. The `TableAccess` is asked again each time: a listener removed from the table is given none. When
the application or the hub refuses, the player gives its button back and asks to reload the page.

A template of the application that replaces `_player.html.twig` passes `player.subscription_url` to the controller's
`renew-url` value; without it, the player keeps the authorization of the page, until it expires.

On iPhone and iPad, Safari lets a page change no volume: the volumes and the fades have no effect there, and it may block
a sound the listener did not start with a gesture of their own. The volume of the device still applies.

## The remote control

The remote control is a card with a form per button, so that it works without JavaScript: the form is sent, and the
page comes back saying what was sent. With the Stimulus controller, the form is sent without leaving the page, and the
status says it.

| Who | Sees and presses |
|---|---|
| The game master | Every short sound, with its real name; each ambience and its stop; each playlist, except one played on demand, and each of its tracks; the stops of the music, of the sound effects and of everything. |
| A player the board lets play | The short sounds only, a hidden one as "Hidden sound N", without its emoji. |
| Another listener | No remote control. |

A press is checked against the stateless CSRF token of the form, then against the soundboard, for the listener the
`TableAccess` names — never one the form names. A form out of its shape answers 400, a refused press 403, a key the
soundboard does not hold 404. A request that accepts `application/json` is answered `{"cue": …}`; another is sent back
to the remote control with `?sent=` and the action.

## The cues

Every listener of the table receives the same cue, as JSON, on the private topic of the table:

```json
{"action": "effect", "channel": "effects", "key": "roar", "name": "Dragon roars", "emoji": "🐉",
 "sound": {"url": "/sounds/effects/roar.ogg", "volume": 80}}
```

| Action | Channel | Also carries |
|---|---|---|
| `effect` | `effects` | `name` and `emoji` (both null for a hidden sound), `sound` with its `url` and `volume`. |
| `ambience` | `ambience` | `name`, `loop` with its `url` and `volume`, `layers` with their `url`, `volume`, `min_gap` and `max_gap` in seconds. |
| `playlist` | `music` | `name`, `mode`, and `steps`: the tracks that start together, each with `name` (null when hidden), `url`, `volume`, `fade_in` and `fade_out` in milliseconds. A shuffled playlist is drawn once, so that everyone hears the same order; one played on demand has no step. |
| `track` | `music` | `index` and one step of one track. |
| `stop` | the channel, or `null` for all | Nothing else. |

The player plays a short sound once, the loop of an ambience without end and each of its layers again after a gap
drawn between its bounds, and the steps of a playlist one after the other, each when all its tracks ended. A new
ambience replaces the former, and so does a new playlist; a stop fades out what plays with the fade of each track.

## Accessibility

The pages are drawn with the Card and Button recipes of the kit: native buttons and forms, titled sections, labelled
range inputs, and a status region that says each cue in words, a hidden sound by a placeholder. An emoji is part of the
label of a button, never the label alone. The button that stops everything takes the `danger` colour of the kit and
says so in words. A listener who does not want sound sets the master to 0; nothing plays before they join.
