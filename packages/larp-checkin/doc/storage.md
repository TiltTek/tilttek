# The stored forms

The rulebook and the awards are kept as plain values: a JSON column or a file. Each is read back with every key checked,
in any order — PostgreSQL's `jsonb` and MySQL's `JSON` give them back in their own —, and a refusal names the place of
the value refused.

## The rulebook

```php
$stored = $rulebook->toArray();
$rulebook = EntryRulebook::fromArray($stored);
```

```json
{
    "version": 1,
    "checkpoints": [
        {"checkpoint": "gate", "rules": {"rules_quiz": true, "waiver": true, "adult": false, "roles": null, "factions": null}},
        {"checkpoint": "wolves-camp", "rules": {"rules_quiz": true, "waiver": false, "adult": false, "roles": ["player", "staff"], "factions": ["Wolves"]}}
    ]
}
```

- The checkpoints are a list, so that a numeric name such as `12` stays a name in JSON; each is named once.
- `roles` and `factions` are null for none, or a list; the rules of a checkpoint read back with `EntryRules::fromArray()`.
- A refusal reads like `checkpoints[1].rules.roles[0]: one of player, npc, staff.`

## The award

```php
$stored = $award->toArray();
$award = ExperienceAward::fromArray($stored);
```

```json
{
    "version": 1,
    "event": "game:2027-spring",
    "points": 3,
    "author": "member:dee",
    "reason": "Spring game, three days.",
    "awarded_at": "2027-05-03T10:00:00.000000Z",
    "recipients": ["member:ana", "member:ben"]
}
```

`awarded_at` is an instant in UTC with microseconds; any other form is refused.
