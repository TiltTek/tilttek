<!-- phil-dev source-sha256=666a75e818487cbe785e303c4fae227fef03627d5065345b524e9583f78ef4c2 -->
# Les formes stockées

Les règles et les dons sont gardés en valeurs simples : une colonne JSON ou un fichier. Chacun est relu avec chaque clé
vérifiée, dans n'importe quel ordre (`jsonb` de PostgreSQL et `JSON` de MySQL les rendent dans le leur), et un refus
nomme la place de la valeur refusée.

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
