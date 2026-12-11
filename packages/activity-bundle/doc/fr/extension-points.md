<!-- phil-dev source-sha256=39fb8a13c5c3e33e6927dc3a1f109da72f8cf0cce04ca196ab5d81974e9a1946 -->
# Points d'extension

| Interface | Étiquette, par configuration automatique | Ce qu'en fait l'application |
|---|---|---|
| `Tilttek\Activity\Projection\Projection` | `tilttek_activity.projection` | Tient un état dérivé du journal, que le bundle fait rattraper et reconstruit |
| `Tilttek\Activity\JournalObserver` | `tilttek_activity.observer` | Est averti de chaque nouvelle entrée, dans le même processus |
| `Tilttek\Activity\Contract\OutOfPlay` | `tilttek_activity.out_of_play` | Dit quels membres ne prennent pas part au jeu, en plus de `out_of_play` |
| `Infrastructure\Webhook\WebhookConsent` | — | Dit si un membre a accepté qu'un abonnement reçoive ses gestes : faites de `WebhookConsent` un alias du service de l'application |
| `Tilttek\Activity\Log\ActivityLog` | — | Remplace le stockage du journal : faites de `ActivityLog` un alias du service de l'application |
| `Tilttek\Activity\Projection\Checkpoints` | — | Remplace le stockage des points de reprise : faites de `Checkpoints` un alias du service de l'application |

Les services `Journal`, `Projector`, `Projections`, `ActivityLog`, `Checkpoints` et `OutOfPlay` sont publics.
