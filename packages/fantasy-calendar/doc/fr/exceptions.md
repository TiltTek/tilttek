<!-- phil-dev source-sha256=4378780979ebfe2cbdf643d5dcdfd157f577673d256e55d400e705446f0df438 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\FantasyCalendar\Exception\FantasyCalendarException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidCalendar` | Un calendrier, une date ou une valeur est refusé : une définition incohérente, une date qui n'existe pas, un tableau qui ne se lit pas — avec alors l'emplacement de la valeur | `months.2.days: is a whole number.` |
| `OutOfRange` | Un calcul sortirait des bornes : une année au-delà d'un million, un jour au-delà de 200 milliards, une plage de jours trop longue, un registre plein | `A year lies from -1000000 to 1000000; it is 1000001.` |
| `CalendarMismatch` | Deux jours de calendriers différents sont comparés ou combinés sans qu'on en ait d'abord converti un | `A day of the calendar "elves" is not a day of the calendar "empire": convert it first.` |
| `UnknownCalendar` | Un calendrier que le registre ne contient pas, ou deux calendriers qu'aucune chaîne de liens ne joint | `No calendar "moon" is registered.` |
