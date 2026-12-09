<!-- phil-dev source-sha256=17fb9563e93d0abb6a938b782eaf730414a4a22de26e86ffac2a634ed3db126d -->
# Les formes stockées

`ProgressCodec` écrit un projet et une réserve en valeurs simples qu'une colonne JSON ou un fichier garde, et les
relit.

```php
['version' => 1, 'id' => 'aloy', 'owner' => 'u-201', 'character' => 'Aloy', 'source' => 'Horizon Zero Dawn',
 'reference' => null, 'visibility' => 'private',
 'budget' => ['currency' => 'CAD', 'planned' => 45000],
 'target' => ['convention' => 'otakuthon-2027', 'name' => 'Otakuthon 2027', 'deadline' => '2027-08-06T14:00:00+00:00'],
 'steps' => [[
     'id' => 'bow', 'title' => 'The bow', 'status' => 'done',
     'startedAt' => '2027-03-02T18:00:00+00:00', 'doneAt' => '2027-03-20T22:00:00+00:00', 'notes' => null,
     'photos' => [['upload' => 'upload-12', 'takenAt' => '2027-03-20T21:55:00+00:00', 'caption' => 'Painted']],
 ]],
 'expenses' => [['id' => 'x1', 'label' => 'EVA foam', 'amount' => 3999, 'spentAt' => '2027-03-01T15:00:00+00:00', 'step' => 'bow']],
 'uses' => [['material' => 'eva-10mm', 'step' => 'bow', 'quantity' => 2]],
 'contestEntry' => null, 'finishedAt' => null]

['version' => 1, 'owner' => 'u-201', 'materials' => [['id' => 'eva-10mm', 'name' => 'EVA foam 10 mm', 'unit' => 'sheet', 'quantity' => 3]]]
```

```php
$codec = new ProgressCodec();
$project = $codec->fromArray($codec->toArray($project));
$stash = $codec->stashFromArray($codec->stashToArray($stash));
```

- Les instants sont écrits en UTC au format `DATE_ATOM` ; un instant avec un autre décalage est lu et converti en UTC.
  Les montants sont dans l'unité mineure de la devise.
- La lecture vérifie chaque clé, exactement, et chaque valeur, comme le fait la bibliothèque ; un refus nomme sa place,
  comme `steps[1].status: one of planned, in-progress, done.` ou `expenses[0]: Expense "x1" is 1 to 10000000000 in the
  minor unit of the currency.`
- Un refus qui porte sur le projet entier nomme `project`, comme `project: Project "aloy" is finished once it has steps
  and every one is done.`
