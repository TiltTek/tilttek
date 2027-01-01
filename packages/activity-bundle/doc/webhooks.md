# Webhooks

A subscription tells another application — a Discord bot, a statistics service — of the gestures of the verbs it
chooses, as each is recorded or cancelled. The bundle puts each delivery on a Messenger bus, as a
`DeliverActivityWebhook`: route it to an asynchronous transport, and the request that recorded the gesture does not
wait for the receiver. Its handler sends it through the `webhook.transport` of Symfony's Webhook component.

```yaml
tilttek_activity:
    webhooks:
        bus: messenger.bus.default
        subscriptions:
            discord:
                url: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_URL)%'
                secret: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_SECRET)%'
                verbs: ['game.won', 'quest.*']
                consent: true      # the default: each member must have agreed

framework:
    messenger:
        routing:
            Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook: async
```

| Key | Rule |
|---|---|
| name | 1 to 64 lower-case letters, digits, `_` or `-`, starting with a letter |
| `url` | An `https` address |
| `secret` | What the deliveries are signed with |
| `verbs` | At least one pattern, such as `game.*` |
| `consent` | Whether each member must have agreed before their gestures are sent; true by default |

It needs `symfony/webhook` and `symfony/messenger`; without them, a configured subscription fails when the container
is compiled.

## Signed deliveries

The Webhook component signs each delivery with the subscription's `secret`. With `phil/standard-webhooks-bundle` and
its `webhook_transport: true`, the deliveries are signed per Standard Webhooks with its own signing keys instead: give
each subscription the secret `phil_standard_webhooks.signing_keys`, which names those keys rather than being one, so
that no key travels with the queued messages. That bundle also refuses an address of the internal network.

## The body

The body follows Standard Webhooks and holds identifiers only; the context of the activity is never sent:

```json
{
    "type": "activity.recorded",
    "timestamp": "2026-11-07T12:00:00+00:00",
    "data": {
        "position": 42,
        "kind": "recorded",
        "key": "game:812:player:44",
        "member": "member:44",
        "verb": "game.won",
        "object": "game:812",
        "quantity": 1,
        "occurred_at": "2026-11-07T10:00:00+00:00"
    }
}
```

`type` is `activity.recorded` or `activity.cancelled`; the delivery's id is `activity-` and the entry's position, the
same on every attempt, for the receiver to drop a repeat. Only a new entry is sent: a gesture recorded again under its
key is not.

## Decided again before it leaves

The queued message names the subscription and the entry's position, nothing else: neither the member nor the secret
waits in the queue. Just before sending, the handler reads the entry again from the journal and asks again for the
consents and the members out of play: a member who withdrew their consent, was taken out of play or was erased while
the message waited is not sent, and a subscription removed from the configuration is sent nothing. An entry the
journal cannot read yet — its transaction not committed — makes the message fail, for Messenger to retry it; so does
an entry erased at the very end of the journal, which looks the same. Each retry waits `gap_wait`, between a second and
15 minutes, and the transport's `max_retries` ends them. After the last retry, the message goes to the failure
transport, if there is one. It holds a position and a subscription name only. A `gap_wait` above 15 minutes needs more
retries than the default three.

## The members' consent

A subscription with `consent: true` sends nothing about a member until the application says they agreed. Alias
`Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent` to a service that reads the application's record of
consents; until then, `NoWebhookConsent` answers that no one agreed:

```yaml
services:
    Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent: '@App\Activity\WebhookConsents'
```

When the object of a gesture is another member — kudos given to someone, of the kind `privacy.member_kind` —, that
member's consent is asked too; without it, the object is sent as null. A subscription with `consent: false` is for a
receiver the site itself runs.

The members out of play are never sent: the journal tells no observer of their gestures, and a member out of play who
is the object of another's gesture is sent as null, whatever the subscription's consent. An erasure does not reach a
receiver that was already told: say so in the site's privacy policy.
