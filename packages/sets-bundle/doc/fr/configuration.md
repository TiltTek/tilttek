<!-- phil-dev source-sha256=c1a1f59fe6b5b6359f3e8629745350eb68d91defad02d73560e5217af65cd70c -->
# Configuration

```yaml
# config/packages/tilttek_sets.yaml
tilttek_sets:
    definition_store: App\Sets\DefinitionStore   # a Tilttek\Sets\Contract\DefinitionStore
    completion_store: App\Sets\CompletionStore   # a CompletionStore that also implements PendingDeliveries
    clock: clock
    backoff:
        first_delay: 60        # seconds after a first failure
        longest_delay: 86400   # never longer
        report_after: 3        # DeliveryKeepsFailing from the third failure in a row
    schedule:
        frequency: 5 minutes
        limit: 100
```

| Clé | Par défaut | Ce qu'elle règle |
|---|---|---|
| `definition_store` | null | L'identifiant du service du stockage des définitions ; `InMemoryDefinitionStore` quand il est nul. |
| `completion_store` | null | L'identifiant du service du stockage des complétions ; `InMemoryCompletionStore` quand il est nul. |
| `clock` | null | L'identifiant du service de l'horloge PSR-20 qui date les complétions ; l'horloge en UTC de la bibliothèque quand il est nul. |
| `backoff.first_delay` | `60` | Le délai, en secondes, avant d'informer de nouveau un détenteur dont la remise a échoué ; doublé après chaque échec qui suit. |
| `backoff.longest_delay` | `86400` | Le plus long délai, en secondes, pas sous le premier. |
| `backoff.report_after` | `3` | Les échecs de suite à partir desquels chaque échec est annoncé par un événement `DeliveryKeepsFailing`. |
| `schedule.enabled` | `true` | Si le planificateur `tilttek_sets` est enregistré, quand `symfony/scheduler` est installé. |
| `schedule.frequency` | `5 minutes` | L'intervalle entre deux exécutions : un format relatif, ou des secondes. |
| `schedule.limit` | `100` | Le plus de détenteurs qu'une exécution informe, de 1 à 10 000. |

`Sets` écoute le service `event_dispatcher`, quand l'application en a un : les événements des complétions, et ceux des
échecs répétés, parviennent à ses écouteurs.

Un plus long délai sous le premier, ou une limite hors bornes, est refusé à la construction du conteneur.

L'état et le verrou du planificateur sont des options de `scheduler.schedules.tilttek_sets`, que le bundle préremplit :
[L'état du planificateur](resuming-deliveries.md#létat-du-planificateur).
