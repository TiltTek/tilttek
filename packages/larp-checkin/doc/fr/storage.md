<!-- phil-dev source-sha256=f584ec66a96721c9b1a3eed614a887b351a255c3161c2ae6ea8b7d901ee02b0b -->
# Les formes stockées

Les règles et les dons sont gardés en valeurs simples : une colonne JSON ou un fichier. Chacun est relu avec chaque
clé vérifiée, dans son ordre, et un refus nomme la place de la valeur refusée.

## Les règles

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

- Les points de contrôle sont une liste, pour qu'un nom numérique comme `12` reste un nom en JSON ; chacun est nommé
  une fois.
- `roles` et `factions` valent null pour aucun, ou une liste ; les règles d'un point se relisent avec
  `EntryRules::fromArray()`.
- Un refus se lit comme `checkpoints[1].rules.roles[0]: one of player, npc, staff.`

## Le don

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

`awarded_at` est un instant en UTC avec les microsecondes ; toute autre forme est refusée.
