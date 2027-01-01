<!-- phil-dev source-sha256=c9dbc82bbf1ac52d816495300bee9732cbf673c6005971a8bd322e553d16c25b -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekActivityBundle` | Le bundle, sa configuration, et le module de vie privée quand `phil/privacy-bundle` est installé |
| `Infrastructure\DependencyInjection\ActivityServices` | Les services et les étiquettes |
| `Infrastructure\Doctrine\ActivityTables` | Les deux tables |
| `Infrastructure\Doctrine\ActivitySchemaListener` | Les tables dans le schéma que génère l'ORM |
| `Infrastructure\Doctrine\DbalActivityLog` | Le journal sur Doctrine DBAL |
| `Infrastructure\Doctrine\DbalCheckpoints` | Les points de reprise sur Doctrine DBAL |
| `Infrastructure\Lock\SymfonyProjectionLock` | Le verrou de chaque projection, sur un `LockFactory` de Symfony |
| `Infrastructure\Messenger\MessengerProjections` | L'observateur qui envoie leurs messages aux projections |
| `Infrastructure\Messenger\CatchUpProjection` | Le message : le nom d'une projection et la position d'une entrée |
| `Infrastructure\Messenger\CatchUpProjectionHandler` | Fait rattraper la projection, une seule fois au-delà de son entrée |
| `Infrastructure\Console\CatchUpCommand` | `tilttek:activity:catch-up` |
| `Infrastructure\Console\RebuildCommand` | `tilttek:activity:rebuild` |
| `Infrastructure\Console\StatusCommand` | `tilttek:activity:status` |
| `Infrastructure\Console\ExportConfigurationCommand` | `tilttek:activity:export-configuration` |
| `Infrastructure\Console\ImportConfigurationCommand` | `tilttek:activity:import-configuration` |
| `Infrastructure\Configuration\ActivityConfiguration` | Les verbes, les règles et les abonnements portés d'un site à un autre |
| `Infrastructure\Webhook\ActivityWebhooks` | L'observateur qui met en file une livraison de chaque nouvelle entrée aux abonnements |
| `Infrastructure\Webhook\DeliverActivityWebhook`, `DeliverActivityWebhookHandler` | Une livraison en file, et son envoi, décidé de nouveau |
| `Infrastructure\Webhook\ActivityWebhookEvents` | Ce qu'un abonnement peut apprendre d'une entrée |
| `Infrastructure\Webhook\WebhookSubscription` | Un destinataire, son adresse, son secret, ses verbes et son accord |
| `Infrastructure\Webhook\WebhookConsent`, `NoWebhookConsent` | Si un membre a donné son accord ; personne, par défaut |
| `Infrastructure\Privacy\ActivityPrivacy` | L'export et l'effacement d'un membre |
| `Infrastructure\Privacy\WrittenEntries` | Un journal qui remet chaque entrée écrite, sans attendre une position manquante |
