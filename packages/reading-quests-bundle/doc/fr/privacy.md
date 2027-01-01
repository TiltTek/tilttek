<!-- phil-dev source-sha256=a15add0300a78cdb666257219992aa12f040ba052b7aedbe4607bd9a56bfbcf4 -->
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

L'effacement du journal oublie aussi les clés d'idempotence. Une ancienne position de lecture encore dans une file, ou
gardée hors ligne par un client, serait enregistrée comme nouvelle. Avant d'effacer, annulez ce qui attend pour le
membre ; et vérifiez que le membre existe encore avant d'appeler `ReadingTracker::record()`.

Avec `store: memory`, le module n'est pas enregistré : rien ne survit au conteneur.
