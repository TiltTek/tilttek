<!-- phil-dev source-sha256=10f647d8cf776f48c800fd107e2a027339fef66eb66474116f304723c0fd71ef -->
# Points d'extension

| Point | Ce que fournit une application | Où |
|---|---|---|
| `Log\ActivityLog` | Le stockage du journal, à la place de `InMemoryActivityLog` | [Écrire un journal](writing-a-journal.md) |
| `Projection\Projection` | Un état dérivé qui lui est propre, tenu à jour à partir du journal et reconstruit quand une règle change | [Projections](projections.md#en-écrire-une) |
| `Projection\ReplayedProjection` | Le même, averti quand la relecture d'une reconstruction est finie | [Projections](projections.md#le-projecteur) |
| `Projection\Checkpoints` | L'endroit où chaque projection s'est arrêtée, à la place de `InMemoryCheckpoints` | [Projections](projections.md#le-projecteur) |
| `Contract\OutOfPlay` | Les membres qui ne prennent pas part au jeu — le personnel par son rôle, les robots par leur marque | [Enregistrer l'activité](recording.md#membres-hors-jeu) |
| `JournalObserver` | Ce qui se fait juste après l'écriture d'une entrée, dans le même processus | [Enregistrer l'activité](recording.md#observateurs) |
| `Psr\Clock\ClockInterface` | L'horloge qui date chaque entrée : celle du système en production, une horloge fixe dans les tests | [Tests](testing.md) |

Chaque point est passé au constructeur du service qui l'utilise. Les services ne gardent aucun état propre entre deux
appels.
