<!-- phil-dev source-sha256=5c6a7c2ba6cdff0dd48f602bbd13f8a2fca111996fbd866cd870858acb34a496 -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekActivityBundle` | Le bundle, sa configuration, et le module de vie privée quand `phil/privacy-bundle` est installé |
| `Infrastructure\DependencyInjection\ActivityServices` | Les services et les étiquettes |
| `Infrastructure\Doctrine\ActivityTables` | Les deux tables |
| `Infrastructure\Doctrine\ActivitySchemaListener` | Les tables dans le schéma que génère l'ORM |
| `Infrastructure\Doctrine\DbalActivityLog` | Le journal sur Doctrine DBAL |
| `Infrastructure\Doctrine\DbalCheckpoints` | Les points de reprise sur Doctrine DBAL |
| `Infrastructure\Messenger\MessengerProjections` | L'observateur qui envoie leurs messages aux projections |
| `Infrastructure\Messenger\CatchUpProjection` | Le message : le nom d'une projection et la position d'une entrée |
| `Infrastructure\Messenger\CatchUpProjectionHandler` | Fait rattraper la projection, une seule fois au-delà de son entrée |
| `Infrastructure\Console\CatchUpCommand` | `tilttek:activity:catch-up` |
| `Infrastructure\Console\RebuildCommand` | `tilttek:activity:rebuild` |
| `Infrastructure\Console\StatusCommand` | `tilttek:activity:status` |
| `Infrastructure\Console\ExportConfigurationCommand` | `tilttek:activity:export-configuration` |
| `Infrastructure\Console\ImportConfigurationCommand` | `tilttek:activity:import-configuration` |
| `Infrastructure\Configuration\ActivityConfiguration` | Les verbes, les règles et les abonnements portés d'un site à un autre |
| `Infrastructure\Webhook\ActivityWebhooks` | L'observateur qui envoie les nouvelles entrées aux abonnements |
| `Infrastructure\Webhook\WebhookSubscription` | Un destinataire, son adresse, son secret, ses verbes et son accord |
| `Infrastructure\Webhook\WebhookConsent`, `NoWebhookConsent` | Si un membre a donné son accord ; personne, par défaut |
| `Infrastructure\Privacy\ActivityPrivacy` | L'export et l'effacement d'un membre |
