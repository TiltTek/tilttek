# Exceptions

The bundle raises the library's exceptions (`Tilttek\Activity\Exception\ActivityException`): `InvalidActivity` for a
wrong verb pattern or rule in the configuration, when the container is compiled, `UnknownVerb`, `RefusedActivity`,
`IdempotencyConflict`, `UnknownProjection` and `InvalidProjection` as the library does. Its own:

| Exception | Raised when | Message, for instance |
|---|---|---|
| `UnexpectedValueException` | A row of the journal or a checkpoint does not read | `A context column holds JSON that is not an object.` |
| `LogicException` | An entry is neither written nor found after its insertion, which only a broken table can cause | `The recorded entry of the key "k" is neither written nor found.` |
| `InvalidConfigurationException` | `store` is not `doctrine` or `memory`, `batch_size` is below 1, a rule's `source` is unknown, or a subscription lacks its `url`, `secret` or `verbs` | Symfony's message |
| `InvalidArgumentException` | A subscription's name is not one, its address is not `https`, or a member out of play is not a reference, when the container is compiled; an imported configuration does not read | `"Discord" is not a subscription name: 1 to 64 lower-case letters, digits, "_" or "-", starting with a letter.` |
| `LogicException` | Subscriptions are configured without `symfony/webhook` and `symfony/messenger` | `Webhook subscriptions are sent by the Webhook component through Messenger: composer require symfony/webhook symfony/messenger.` |
