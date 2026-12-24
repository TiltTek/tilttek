# Real time

The signals reach the other screens of a table through a Mercure hub and the Stimulus controller of the signals.
Mercure suits them: a signal goes one way, from the server to the screens that read its topic; the hub keeps the
connections, so the application's workers hold none; and the topics are private, read only with the authorization
cookie the screen gives. The controller reads the hub with the browser's `EventSource`, without a client library.

With `mercure.hub` configured, `MercureSignalObserver` pushes each signal to the hub as it is raised and as it is marked
as seen. Without a hub, the screens show the signals when they load, and the forms still work.

## The hub

`mercure.hub` names a `HubInterface` service, such as `mercure.hub.default` of MercureBundle. Either kind of hub works:

- a hub reached by its URL, such as the Mercure server or a hub of a hosting service, to which the bundle publishes
  over HTTP with a token;
- the hub built into the FrankenPHP server, which MercureBundle chooses when the hub's `url` is empty, and to which the
  bundle publishes within the server's process.

The built-in hub publishes only from a request served by FrankenPHP: its publishing function does not exist on the
command line. The bundle raises and acknowledges signals from requests only, so the built-in hub serves it. An
application that raises signals from a command or a Messenger consumer names a hub reached by its URL for them;
MercureBundle declares several hubs.

## The topics

Each table has two private topics per period of `mercure.subscription_lifetime`, 300 seconds by default:

| Topic | Signals | Read by |
|---|---|---|
| `urn:tilttek:table-safety:<table>/<period>` | those the whole table sees | every participant and the game master |
| `urn:tilttek:table-safety:<table>/game-master/<period>` | the discreet ones: the open door, the answers to a check-in, and the X-card and Script Change at a table that chose so | the game master |

The table's reference is encoded so that it stays one segment; the period is the number of whole lifetimes since the
Unix epoch, so that the topics change name at the end of each period. A signal goes to the topics of the period it is
pushed in. A screen subscribes to its topics by their exact names, with `match` — or `topic` for a hub of the legacy
protocol —, never by a pattern.

## What is pushed

The JSON of `Signal::toArray()`: the signal's identifier, the table's reference, the kind, the audience and the
moments — the author's reference only on a named signal. Nothing else reaches the hub. An X-card is anonymous unless
the table chose named signals.

## The subscriptions

When a screen loads, `SignalSubscriptions` gives the viewer's authorization cookie the topics they read in the current
period — the table's, and the game master's for the game master —, with a token that expires at the end of the period,
and the screen hands the hub's URL to the Stimulus controller.

A second after the period ends, the controller asks for the next one with `POST /table-safety/{table}/subscription`,
which takes the CSRF token of the page since it sets a cookie: the request checks again that the viewer sits at the
table, and that they run it for the game master's topic, then gives the cookie the topics of the new period and answers
the hub's URL and how many seconds it lasts. The controller listens to the new topics and reads the signals it missed
from the feed. A viewer the application no longer seats is refused, and one who no longer runs the table is given the
table's topic alone.

A subscription is thus revoked within one lifetime, whatever the hub does with a connection already open: the topics a
former game master was authorized for receive no signal once their period is over. The lifetime trades how soon a
lost role stops the signals for how often each screen renews its subscription.

The authorization cookie is one per hub for the whole browser: the last screen opened gives it the topics of that
screen. A game master who opens the table's screen beside their own may thus lose the discreet signals when the
connection is made again, until the next renewal. Their screen reads the feed every 30 seconds as well, so that a signal
is late rather than missed. Someone who follows two tables in one browser has the same limit without that reading: the
signals of the first one come at its next renewal, or when the page is loaded again.

## When the hub fails

A hub that cannot be reached — any `\RuntimeException`, that of a hub by URL as that of the built-in hub — is logged as
a warning, with the signal's identifier and the table's reference, and does not fail the signal: it is stored, and the
screen that raised it shows it. When the connection comes back, the controller reads the signals it missed from the
feed of the table.
