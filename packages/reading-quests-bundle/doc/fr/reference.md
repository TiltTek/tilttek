<!-- phil-dev source-sha256=0704195f1694ed9f58406be53eb960970d1d1d85f287368ba0e4defee9b58a6b -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekReadingQuestsBundle` | Le bundle : sa configuration `tilttek_reading_quests`, et le module de vie privée quand `phil/privacy-bundle` est installé. |
| `Application\ReadingTracker` | Enregistre une position : activités, lecture gardée à sa version, événements ; la lecture courante, relire. |
| `Application\ReaderGoals` | Fixe, remplace, retire et lit l'objectif annuel d'un lecteur. |
| `Application\Readers` | Vérifie un lecteur comme les dépôts l'indexent ; interne. |
| `Domain\ValueObject\StoredReading` | Une lecture telle qu'elle est gardée : son numéro, sa progression, sa version, le total sur lequel elle est comptée. |
| `Domain\Repository\ReadingRepository` | Le contrat des lectures : la dernière lecture d'un livre, une lecture sauvegardée à sa version, un travail fait dans une même transaction que les sauvegardes. |
| `Domain\Repository\GoalRepository` | Le contrat des objectifs : un par lecteur et par année. |
| `Domain\Exception\ReadingConflict` | Une lecture gardée d'abord par une autre requête ; sous `ReadingQuestsExceptionInterface`. |
| `Infrastructure\DependencyInjection\ReadingQuestsServices` | Enregistre les services d'après la configuration, vérifiée à la compilation du conteneur. |
| `Infrastructure\DependencyInjection\OneConnectionPass` | Refuse des lectures et un journal d'activités sur deux connexions. |
| `Infrastructure\Doctrine\DbalReadingRepository` | Les lectures sur une connexion DBAL ; `readingsOf()` et `eraseReader()`. |
| `Infrastructure\Doctrine\DbalGoalRepository` | Les objectifs sur une connexion DBAL ; `goalsOf()` et `eraseMember()`. |
| `Infrastructure\Doctrine\DbalBookShelf` | Les livres sur une connexion DBAL ; `save()` et `remove()`. |
| `Infrastructure\Doctrine\ReadingTables` | Les tables, pour la plateforme de la connexion. |
| `Infrastructure\Doctrine\ReadingSchemaListener` | Ajoute les tables au schéma que l'ORM génère pour leur connexion. |
| `Infrastructure\Doctrine\Rows` | Lit les valeurs d'une ligne comme les pilotes les donnent ; interne. |
| `Infrastructure\Memory\InMemoryReadingRepository` | Les lectures en mémoire, pour les tests ; `reset()`. |
| `Infrastructure\Memory\InMemoryGoalRepository` | Les objectifs en mémoire, pour les tests ; `reset()`. |
| `Infrastructure\Privacy\ReadingPrivacy` | Exporte et efface les lectures et les objectifs d'un lecteur pour `phil/privacy-bundle`. |

Chaque classe est sous `Tilttek\ReadingQuestsBundle`. Les services que le bundle définit à partir de
`tilttek/reading-quests` — `ReadingRecorder`, `ReadingGoals`, `ReadingActivities`, `ReadingMeasure`,
`InMemoryBookShelf` — sont documentés par cette bibliothèque.
