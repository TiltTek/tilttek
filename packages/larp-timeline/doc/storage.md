# The stored form

`TimelineCodec` writes a timeline to plain values a JSON column or a file keeps, and reads them back:

```php
$stored = $codec->toArray($timeline);
$timeline = $codec->fromArray($stored, $calendar);
```

```php
[
    'version' => 1,
    'calendar' => 'reckoning',
    'entries' => [
        [
            'id' => 'truce',
            'title' => 'The truce of the passes',
            'start' => '1420-03-15',
            'end' => '..',                          // open; '' when unknown
            'audience' => 'everyone',               // 'team', or a list of keys
            'reveal' => ['at' => '2027-07-18T01:00:00Z', 'zone' => 'America/Toronto'],   // or null
            'links' => ['plot:passes'],
        ],
    ],
]
```

The entries keep the order they were added. Reading checks that the version is 1 and the calendar is the one given;
that each map has its keys exactly, none missing and none more; each value; and each entry against the calendar, as
`Timeline::of()` does. A refusal names the place of the value: `entries[3].start: "spring" is not a world date…`. An
entry given twice is refused.
