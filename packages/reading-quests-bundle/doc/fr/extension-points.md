<!-- phil-dev source-sha256=114ca5a85df828aae598221f6183d2790ca60a0f4ecf97a0083d6283114ed489 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faire |
|---|---|
| Enregistrer où en est un lecteur | Injecter `Tilttek\ReadingQuestsBundle\Application\ReadingTracker`. |
| Garder et lire des objectifs annuels | Injecter `Tilttek\ReadingQuestsBundle\Application\ReaderGoals`. |
| Éditer les livres en base de données | Injecter `Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf`, avec `shelf.source: doctrine`. |
| Trouver les livres dans le catalogue de l'application | Implémenter `Tilttek\ReadingQuests\BookShelfInterface`, et la nommer dans `shelf.service`. |
| Agir sur une lecture commencée ou terminée | Écouter `ReadingStarted` et `ReadingCompleted` ([Événements](events.md)). |
| Construire des quêtes de lecture | Utiliser `Tilttek\ReadingQuests\ReadingSteps` avec `tilttek/quests-bundle`. |
| Garder les lectures ou les objectifs ailleurs | Faire d'`ReadingRepository` ou de `GoalRepository` un alias de votre propre dépôt. |
| Dire qui peut enregistrer une position | Le vérifier dans l'application avant d'appeler `ReadingTracker`. |

## Services et alias

| Id | Service | Public |
|---|---|---|
| `Tilttek\ReadingQuestsBundle\Application\ReadingTracker` | Enregistre une position. | oui |
| `Tilttek\ReadingQuestsBundle\Application\ReaderGoals` | Les objectifs annuels des lecteurs. | oui |
| `Tilttek\ReadingQuests\ReadingRecorder` | Sur le journal d'activités et l'étagère. | oui |
| `Tilttek\ReadingQuests\ReadingGoals` | Sur le journal d'activités, l'horloge et le fuseau horaire. | oui |
| `Tilttek\ReadingQuests\BookShelfInterface` | Alias d'`InMemoryBookShelf`, de `DbalBookShelf` ou de l'étagère de l'application. | oui |
| `Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository` | Alias de `DbalReadingRepository`, ou d'`InMemoryReadingRepository` avec `store: memory`. | oui |
| `Tilttek\ReadingQuestsBundle\Domain\Repository\GoalRepository` | Alias de `DbalGoalRepository`, ou d'`InMemoryGoalRepository` avec `store: memory`. | oui |
| `Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf` | Les livres en base de données, avec `shelf.source: doctrine`. | oui |
| `Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingSchemaListener` | Étiqueté `doctrine.event_listener` sur `postGenerateSchema`, avec l'ORM. | non |
| `Tilttek\ReadingQuestsBundle\Infrastructure\Privacy\ReadingPrivacy` | Étiqueté `phil_privacy.exporter` et `phil_privacy.eraser`, avec le bundle de vie privée. | non |

## Qui peut enregistrer une position

`ReadingTracker` fait confiance au lecteur qu'on lui donne. L'application lui donne le membre connecté, jamais un
identifiant que porte la requête, et vérifie que le membre peut lire le document — un livre qui lui appartient, un cadre
de sa campagne — avant d'appeler le *tracker*.
