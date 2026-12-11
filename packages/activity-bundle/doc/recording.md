# Recording activity

Inject `Tilttek\Activity\Journal` where a gesture happens — an event listener, a Messenger handler, a controller — and
record the gesture with a key built from what makes it unique:

```php
$this->journal->record(Activity::of(
    'game:'.$game->id.':player:'.$player->id,
    'member:'.$player->id,
    'game.played',
    $game->endedAt,
    'game:'.$game->id,
    context: ['system' => $game->system],
));
```

A listener that runs twice, a message delivered again or a command run again records nothing more: the key counts
once. When the gesture is undone, cancel it by the same key:

```php
$this->journal->cancel('order:'.$order->number.':paid');
```

The verbs of `tilttek_activity.verbs` are checked before anything is written. See the library's documentation for the
activity, the key, the context and the observers.

## Rules and members out of play

```yaml
tilttek_activity:
    verbs: ['game.*', 'news.commented']
    rules:
        game.scored: { source: client, max: 100 }               # a browser game may send it, 100 at most
        level.reached: { source: client, measure: true, max_step: 5 }
    out_of_play: ['member:1', 'member:2']                         # the staff, the test accounts
```

A rule says who may record a verb — `server`, the application's code only, the default of every verb, or `client`, a
client authenticated by a token as well — and the bounds of its quantity; a gesture outside them raises
`RefusedActivity` before anything is written. The application says who records: `$journal->record($activity,
Source::Client)` in the endpoint a browser game calls. A rule declares its pattern as a verb.

The members out of play — `out_of_play`, and the answers of the services that implement
`Tilttek\Activity\Contract\OutOfPlay`, such as one that reads the staff's role — are recorded, but neither the
projections nor the webhooks hear of them. The library's documentation, *Recording activity*, gives the measures and
the details.
