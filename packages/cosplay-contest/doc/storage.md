# The stored forms

`ContestCodec` writes registrations and a running order in plain values a JSON column or a file keeps, and reads them
back.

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

- The registrations keep their contest, so that they read back on their own; the entries keep the order they came in
  and their status.
- Instants are written in UTC as `DATE_ATOM`; an instant with another offset is read and converted to UTC.
- Reading checks every key, exactly, and every value, as the library does; a refusal names its place, as
  `entries[1].photos: one of none, contest, public.` or `contest.divisions[0]: Division "beginner" takes 1 to 1000
  entries, or has no limit.`
- A running order is read against the registrations it belongs to: each entry registered, once, each division in one
  block.
