<!-- phil-dev source-sha256=208cca302b16587356ee9d8fcd14881343bd6e55dc963c1b59eceb81f899bad2 -->
# Événements

`ReadingTracker` remet les événements de `phil/reading-progress` au répartiteur d'événements de l'application, une fois
la lecture gardée :

| Événement | Quand |
|---|---|
| `Phil\ReadingProgress\ReadingStarted` | La première position d'une lecture. |
| `Phil\ReadingProgress\ReadingCompleted` | La position qui la termine, au-delà du pourcentage d'achèvement. |

Chacun porte l'identifiant du document, celui du lecteur et l'heure, jamais le texte. Une position gardée après un
conflit réessayé répartit ses événements une seule fois ; une position qui rencontre un conflit ne répartit rien.

Un écouteur qui lève une exception n'arrête pas l'autre événement ; le sien n'est pas réparti de nouveau. La lecture et
ses activités sont gardées.

```php
use Phil\ReadingProgress\ReadingCompleted;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final readonly class CongratulateTheReader
{
    public function __invoke(ReadingCompleted $event): void
    {
        // A badge, a notification, a celebration on the next page.
    }
}
```

Les activités du journal sont annoncées par `tilttek/activity-bundle` à ses propres observateurs et projections : une
quête de `tilttek/quests-bundle` les suit là, non par ces événements.

Sans répartiteur d'événements dans le conteneur, rien n'est réparti et le reste se poursuit.
