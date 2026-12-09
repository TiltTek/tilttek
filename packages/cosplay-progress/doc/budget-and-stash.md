# Budget and stash

## The budget

A `Budget` holds the currency of a project, an ISO 4217 code of three capital letters, and the amount planned in the
minor unit of that currency — cents for CAD —, or none when the maker only counts what they spend.

```php
$project = $project->withBudget(new Budget('CAD', 45_000))
    ->spend(new Expense('x1', 'EVA foam', 3_999, $now, 'bow'))
    ->spend(new Expense('x2', 'Wig', 4_500, $now));

$project->spent();          // 8499
$project->remaining();      // 36501, negative once over budget; null without an amount planned
$project->isOverBudget();
```

An expense needs a budget, for its currency; it goes to a step of the project, or to none. Amounts are whole numbers
from 1 to 10 000 000 000 in the minor unit, 2 000 expenses a project. Once a project holds expenses, its budget changes
its amount but keeps its currency. The library does not convert currencies.

## The stash

A `Stash` holds the materials of one maker, shared by all their projects, 1 000 materials at most. Each `Material` is
counted in whole units of the unit the maker chooses — `cm`, `g`, `sheet`.

```php
$stash = new Stash('u-201')
    ->add(new Material('eva-10mm', 'EVA foam 10 mm', 'sheet', 3))
    ->add(new Material('worbla', 'Worbla', 'sheet'))
    ->restock('worbla', 2);
```

A material is never taken below zero: `take()` refuses more than the stash holds.

## Material a step takes

`useFrom()` takes material from the stash of the project's owner for one of its steps. It returns the project, which
records the use, and the stash, which holds that much less; keep both.

```php
[$project, $stash] = $project->useFrom($stash, new MaterialUse('eva-10mm', 'bow', 2));
```

The stash of another member is refused, and so is a step the project does not hold or a material the stash does not
hold. A project records 2 000 uses at most.
