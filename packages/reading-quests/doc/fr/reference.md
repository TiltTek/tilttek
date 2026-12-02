<!-- phil-dev source-sha256=95c06e2b2f305f9816a943ae1832175b7b2dce674f9bf242936d07215c5766ca -->
# Référence

Chaque type public du paquet, avec son rôle.

## Livres et mesures

| Type | Rôle |
|---|---|
| `Book` | Un document tel que les quêtes le voient : son identifiant, son nombre de pages et ses faits. |
| `BookShelfInterface` | Trouve un livre par l'identifiant de son document. |
| `InMemoryBookShelf` | Jusqu'à 100 000 livres en mémoire, à partir d'objets ou de valeurs simples. |
| `ReadingUnit` | Des pages ou des minutes. |
| `ReadingMeasure` | Comment le site compte une quantité : le total d'un livre et la quantité atteinte à une progression. |

## Enregistrement

| Type | Rôle |
|---|---|
| `ReadingVerbs` | Les verbes `book.started`, `book.read` et `book.finished`, et le motif `book.*`. |
| `ReadingActivities` | Transforme un pas de lecture en ses activités, avec des clés d'idempotence. |
| `ReadingRecorder` | Enregistre une position et ses activités en un seul appel. |
| `ReadingUpdate` | Ce que l'enregistreur a fait : la mise à jour de la progression, les entrées du journal et la quantité nouvellement comptée. |

## Quêtes et objectifs

| Type | Rôle |
|---|---|
| `ReadingSteps` | Les étapes de `tilttek/quests` qui ouvrent, terminent ou lisent des livres choisis par leurs faits. |
| `ReadingGoal` | L'objectif d'un lecteur pour une année civile : des livres terminés, ou des pages ou des minutes lues. |
| `ReadingGoals` | Lit dans le journal où en est un lecteur sur un objectif. |
| `GoalProgress` | Ce qui est fait, la cible, le rythme régulier, ce qui reste, le pourcentage. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\ReadingQuestsExceptionInterface` | Toute exception de la bibliothèque. |
| `Exception\InvalidReadingQuest` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\UnknownBook` | L'étagère ne contient aucun livre de cet identifiant. |
