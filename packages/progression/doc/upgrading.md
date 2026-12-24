# Upgrading

## From 0.5 to 0.6

### A store of streaks marks a reminder as told

`Store\StreakStore` gains a method, which `Progression::remind()` calls after each notice in place of `remind()`:

```php
public function markReminded(Reminder $read, int $unit): void;
```

A store of the application adds it. It sets the last unit told to `$unit` on the reminder of `$read->streak` and
`$read->member`, only if its minutes are still `$read->minutes`, and does nothing otherwise: it never inserts a reminder,
so that one stopped, changed or erased while the members are being told stays so. In SQL, one conditional statement:

```sql
UPDATE app_streak_reminder SET last_unit = ? WHERE member = ? AND streak = ? AND minutes = ?;
```

The stores in memory and of `tilttek/progression-bundle` 0.6 have it: an application that uses them changes nothing.
