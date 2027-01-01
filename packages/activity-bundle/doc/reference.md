# Reference

| Class | Role |
|---|---|
| `TilttekActivityBundle` | The bundle, its configuration, and the privacy module when `phil/privacy-bundle` is installed |
| `Infrastructure\DependencyInjection\ActivityServices` | The services and the tags |
| `Infrastructure\Doctrine\ActivityTables` | The two tables |
| `Infrastructure\Doctrine\ActivitySchemaListener` | The tables in the schema the ORM generates |
| `Infrastructure\Doctrine\DbalActivityLog` | The journal on Doctrine DBAL |
| `Infrastructure\Doctrine\DbalCheckpoints` | The checkpoints on Doctrine DBAL |
| `Infrastructure\Lock\SymfonyProjectionLock` | The lock of each projection, on a Symfony `LockFactory` |
| `Infrastructure\Messenger\MessengerProjections` | The observer that sends the projections their messages |
| `Infrastructure\Messenger\CatchUpProjection` | The message: a projection's name and an entry's position |
| `Infrastructure\Messenger\CatchUpProjectionHandler` | Catches the projection up, once past its entry |
| `Infrastructure\Console\CatchUpCommand` | `tilttek:activity:catch-up` |
| `Infrastructure\Console\RebuildCommand` | `tilttek:activity:rebuild` |
| `Infrastructure\Console\StatusCommand` | `tilttek:activity:status` |
| `Infrastructure\Console\ExportConfigurationCommand` | `tilttek:activity:export-configuration` |
| `Infrastructure\Console\ImportConfigurationCommand` | `tilttek:activity:import-configuration` |
| `Infrastructure\Configuration\ActivityConfiguration` | The verbs, rules and subscriptions carried from one site to another |
| `Infrastructure\Webhook\ActivityWebhooks` | The observer that queues a delivery of each new entry to the subscriptions |
| `Infrastructure\Webhook\DeliverActivityWebhook`, `DeliverActivityWebhookHandler` | A delivery queued, and its sending, decided again |
| `Infrastructure\Webhook\ActivityWebhookEvents` | What a subscription may be told of an entry |
| `Infrastructure\Webhook\WebhookSubscription` | A receiver, its address, its secret, its verbs and its consent |
| `Infrastructure\Webhook\WebhookConsent`, `NoWebhookConsent` | Whether a member agreed; no one, by default |
| `Infrastructure\Privacy\ActivityPrivacy` | The export and the erasure of a member |
| `Infrastructure\Privacy\WrittenEntries` | A journal that hands every entry written, without waiting for a missing position |
