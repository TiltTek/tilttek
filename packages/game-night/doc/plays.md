# Plays

`NightPlays::record()` sends a game played at a table of the night to the application's play log, through
`Contract\PlayJournal`. It keeps nothing itself.

A game is recorded once the night has started, unless it is cancelled. It is played at a table of the night, by
confirmed members, at least one and each once, and by guests those members brought; the game is in the catalogue.
The `PlayedGame` the play log receives holds the night, the table, the game, the members by their identifiers, the
guests as a number, the moment it was recorded and, when known, the minutes it lasted.

## The same play sent twice

A form sent twice, or a request made again, sends the same play twice. Give `record()` an `id`, drawn when the form is
shown:

```php
$plays->record('night-1', 'table-1', 'azul', ['ada', 'bob'], id: 'play-5f3c');
```

The `PlayedGame` carries it to the play log, which keeps one play for an identifier. Without it, two plays of the same
game at the same table cannot be told apart, and both are kept.
