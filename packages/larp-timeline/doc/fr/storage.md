<!-- phil-dev source-sha256=4ebd3cd8c6eb0fc4016caed7e6d349214316a61692e4c94a9743e629752e4351 -->
# La forme stockée

`TimelineCodec` écrit une ligne du temps en valeurs simples qu'une colonne JSON ou un fichier garde, et les relit :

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

Les entrées gardent leur ordre d'ajout. La lecture vérifie que la version est 1 et que le calendrier est celui donné ;
que chaque table a exactement ses clés, aucune manquante et aucune de plus ; chaque valeur ; et chaque entrée contre le
calendrier, comme le fait `Timeline::of()`. Un refus nomme le lieu de la valeur :
`entries[3].start: "spring" is not a world date…`. Une entrée donnée deux fois est refusée.
