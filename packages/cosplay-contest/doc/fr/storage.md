<!-- phil-dev source-sha256=1c6997bacdcb796448d26d723ab6dc4f4aa4ebf5da85fbda60e3b31a070a6c42 -->
# Les formes stockées

`ContestCodec` écrit les inscriptions et un ordre de passage en valeurs simples qu'une colonne JSON ou un fichier
garde, et les relit.

```php
['version' => 1, 'contest' => [
    'id' => 'spring', 'name' => 'Spring masquerade',
    'divisions' => [['id' => 'beginner', 'label' => 'Beginner', 'capacity' => 20, 'stageSeconds' => 120]],
    'opens' => '2027-03-01T14:00:00+00:00', 'closes' => '2027-05-01T04:00:00+00:00',
    'entriesPerPerson' => 1, 'changeoverSeconds' => 30,
], 'entries' => [[
    'id' => 'e-17', 'division' => 'beginner', 'contestants' => ['u-201'], 'character' => 'Aloy',
    'source' => 'Horizon Zero Dawn', 'stageSeconds' => 90, 'music' => 'upload-88', 'photos' => 'public',
    'minor' => false, 'guardianConsent' => false, 'status' => 'registered',
]]]

['version' => 1, 'entries' => ['e-17', 'e-4'], 'breakSeconds' => 300]
```

```php
$codec = new ContestCodec();
$registrations = $codec->fromArray($codec->toArray($registrations));
$order = $codec->orderFromArray($codec->orderToArray($order), $registrations);
```

- Les inscriptions gardent leur concours, pour se relire seules ; les inscriptions gardent leur ordre d'arrivée et
  leur statut.
- Les instants s'écrivent en UTC au format `DATE_ATOM` ; un instant à un autre décalage est lu et converti en UTC.
- La lecture vérifie chaque clé, exactement, et chaque valeur, comme la bibliothèque le fait ; un refus nomme sa
  place, comme `entries[1].photos: one of none, contest, public.` ou `contest.divisions[0]: Division "beginner" takes
  1 to 1000 entries, or has no limit.`
- Un ordre de passage se lit contre les inscriptions auxquelles il appartient : chaque inscription inscrite, une fois,
  chaque division d'un seul bloc.
