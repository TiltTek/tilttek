<!-- phil-dev source-sha256=3c4cdfe8a15a118201a1676b464be69a900df636a1c2e5be266552e1fbecfbe4 -->
# Objectifs annuels

Un lecteur peut se fixer un objectif pour une année civile : un nombre de livres terminés, ou une quantité de pages ou
de minutes lues. L'application garde l'objectif avec le lecteur ; `ReadingGoals` lit dans le journal où il en est.

```php
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingGoals;
use Tilttek\ReadingQuests\ReadingUnit;

$goals = new ReadingGoals($journal, $clock, new DateTimeZone('America/Toronto'));

$progress = $goals->progress('member:44', ReadingGoal::books(2027, 24));
$progress->done;        // books finished in 2027
$progress->remaining(); // 0 once reached
$progress->percent();   // 0 to 100
$progress->expected;    // what an even pace through the year would have reached by now
$progress->ahead();     // negative when behind that pace

$goals->progress('member:44', ReadingGoal::amount(2027, 6_000, ReadingUnit::Pages));
```

- **L'année** va du 1er janvier au 1er janvier suivant, à minuit dans le fuseau horaire donné, UTC par défaut, et se lit
  sur le moment de chaque activité. Un objectif vise une année de 1970 à 9998 et demande de 1 à 1 000 000 000.
- **Changer la cible** en cours d'année ne fait rien perdre : `withTarget()` donne le même objectif avec une autre
  cible, et la progression se relit dans le journal.
- **Un objectif de livres** compte `book.finished`, un livre relu comptant de nouveau ; **un objectif de quantité**
  totalise `book.read`. Le journal ne filtre pas par unité : un site mesure en pages ou en minutes, pas les deux, et un
  objectif de quantité est dans l'unité du site.
- **Le rythme est celui du lecteur seul.** Les chiffres vont au lecteur seulement ; la bibliothèque ne classe personne,
  et un lecteur en retard sur le rythme apprend de combien, rien de plus.

`ReadingGoals::progress()` lit les totaux d'un membre sur une année par `Journal::totals()`. Une page qui montre les
objectifs de nombreux lecteurs à la fois garde plutôt ses propres totaux dans une projection de `tilttek/activity`.
