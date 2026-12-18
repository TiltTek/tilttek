# Diets and safety

At the event, the team calls the players by the names of their characters. The kitchen must know who eats what, and
the safety team what to know to help a player in trouble: a care roster gives each of them their part, by character
name, and nobody else reads either.

```php
$stewards = Stewards::of('passes')
    ->with('chef', Responsibility::Kitchen)
    ->with('medic', Responsibility::Safety)
    ->with('lead', Responsibility::Kitchen, Responsibility::Safety);

$roster = CareRoster::draw($stewards, $reader, Responsibility::Kitchen, $careNotes, $cast, 'fr-CA');

foreach ($roster->lines as $line) {
    // $line->name, $line->player, $line->note
}
```

- `Stewards` lists, by their identifier on the site, the members of the team who answer for the kitchen or for safety,
  100 at most per game. `with()` replaces what a member answered for; `without()` takes them off.
- `CareRoster::draw()` refuses with `NotResponsible` a reader who does not hold the responsibility asked for, before
  any note is read. The kitchen reads only the diets, the safety team only the safety notes.
- The lines are sorted by character name in the collation of the locale given, `und` by default; a character without a
  note for that responsibility is left out. A roster lists up to 5 000 characters of the game of the stewards, each
  once.

## Where the notes come from

The library keeps no diet and no safety note, and a template should declare no such field: they are health data. The
site implements `Contract\CareNotes` and reads, for the player of each character, its `CareNote` from its own
encrypted store — phil/participant-safety-info for safety, phil/meal-planning for diets — each time a roster is drawn.
A note is 1 to 2 000 characters.

The reader is the member the site authenticated: the library trusts the identifier it is given, and only decides what
that member reads.
