<!-- phil-dev source-sha256=e7039bb4f577bdad2f86d728eded9986dd4861dcda54cf6ecc0ff6883f32b8ed -->
# Vie privée

Quand `phil/privacy-bundle` est installé et que les lectures sont gardées en base de données, `ReadingPrivacy` prend
part à ses demandes d'accès et d'effacement, sous le module `tilttek_reading_quests`. La personne concernée est un
lecteur du genre de `privacy.member_kind` : la personne 44 est `member:44` par défaut.

## L'export

```json
{
    "readings": [
        {"book": "core-rules", "reading": 1, "block": "chapter-3", "offset": 120, "furthest_percent": 42,
         "updated_at": "2026-12-01T20:15:03.250+00:00", "completed_at": null, "unit": "pages", "total": 320}
    ],
    "goals": [
        {"year": 2026, "target": 12, "unit": null}
    ]
}
```

Chaque lecture de chaque livre, par livre puis par numéro, et chaque objectif, par année. Un lecteur qui n'a ni l'un
ni l'autre n'exporte rien. La citation qui ancre une position est un texte du livre, non du lecteur : elle est laissée
de côté.

`unit` et `total` disent ce que comptait le livre entier au début de la lecture ; les deux sont null pour une lecture
non commencée.

## L'effacement

Les lectures et les objectifs sont supprimés ; le rapport le dit de `tilttek_reading_progress` et de
`tilttek_reading_goal`. Un effacement renvoyé ne trouve rien de plus et rapporte la même chose.

Les activités que les positions d'un lecteur ont données appartiennent au journal : `tilttek/activity-bundle` les
exporte et les efface avec son propre module. Les livres appartiennent au catalogue et ne contiennent rien d'un lecteur.

Avec `store: memory`, le module n'est pas enregistré : rien ne survit au conteneur.
