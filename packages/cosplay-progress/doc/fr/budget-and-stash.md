<!-- phil-dev source-sha256=b4513703bcc79b34e22a626eafd9fb73cf2c4093fa3318ff80930b520d4ecfd0 -->
# Budget et réserve

## Le budget

Un `Budget` tient la devise d'un projet, un code ISO 4217 de trois lettres capitales, et le montant prévu dans l'unité
mineure de cette devise — les cents pour le CAD —, ou aucun quand l'auteur compte seulement ce qu'il dépense.

```php
$project = $project->withBudget(new Budget('CAD', 45_000))
    ->spend(new Expense('x1', 'EVA foam', 3_999, $now, 'bow'))
    ->spend(new Expense('x2', 'Wig', 4_500, $now));

$project->spent();          // 8499
$project->remaining();      // 36501, negative once over budget; null without an amount planned
$project->isOverBudget();
```

Une dépense demande un budget, pour sa devise ; elle va à une étape du projet, ou à aucune. Les montants sont des
nombres entiers de 1 à 10 000 000 000 dans l'unité mineure, 2 000 dépenses par projet. Une fois que le projet a des
dépenses, son budget change de montant mais garde sa devise. La bibliothèque ne convertit pas les devises.

## La réserve

Une `Stash` tient les matériaux d'un auteur, partagés par tous ses projets, 1 000 matériaux au plus. Chaque `Material`
se compte en unités entières de l'unité que l'auteur choisit — `cm`, `g`, `sheet`.

```php
$stash = new Stash('u-201')
    ->add(new Material('eva-10mm', 'EVA foam 10 mm', 'sheet', 3))
    ->add(new Material('worbla', 'Worbla', 'sheet'))
    ->restock('worbla', 2);
```

Un matériau n'est jamais entamé sous zéro : `take()` refuse plus que ce que la réserve tient.

## Les matériaux qu'une étape prend

`useFrom()` prend des matériaux dans la réserve de l'auteur du projet pour une de ses étapes. Elle rend le projet, qui
note l'usage, et la réserve, qui en tient d'autant moins ; gardez les deux.

```php
[$project, $stash] = $project->useFrom($stash, new MaterialUse('eva-10mm', 'bow', 2));
```

La réserve d'un autre membre est refusée, tout comme une étape que le projet n'a pas ou un matériau que la réserve n'a
pas. Un projet note 2 000 usages au plus.
