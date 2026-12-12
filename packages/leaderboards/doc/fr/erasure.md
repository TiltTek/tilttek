<!-- phil-dev source-sha256=8e6dc8348212ac5ef694e79dba5cada9e0f1b9421f0c1af64eb4d8c0462457ed -->
# Effacement

## L'exportation

`Leaderboards::export($member)` retourne ce que les classements contiennent au sujet d'un membre :

```php
[
    'appearance' => ['visibility' => 'pseudonym', 'pseudonym' => 'Le Nain Gris'],
    'scores' => [['board' => 'games-month', 'period' => '2026-11', 'value' => 7, 'reached_at' => '2026-11-03T10:00:00+00:00']],
    'placings' => [['board' => 'games-month', 'period' => '2026-10', 'rank' => 2, 'value' => 7, 'reached_at' => '2026-10-02T10:00:00+00:00']],
    'leagues' => [
        'tiers' => ['weekly-xp' => 'silver'],
        'memberships' => [['board' => 'weekly-xp', 'week' => '2026-w45', 'tier' => 'bronze', 'division' => 3, 'joined_at' => '2026-11-03T10:00:00+00:00', 'movement' => 'promoted']],
    ],
    'exclusions' => [['board' => 'games-month', 'from' => '2026-11-07T12:00:00+00:00', 'until' => '2026-11-30T00:00:00+00:00', 'reason' => 'Parties enregistrées deux fois', 'recorded_at' => '2026-11-07T12:00:00+00:00', 'lifted_at' => null]],
]
```

## L'effacement

`Leaderboards::erase($member)` retire les contributions et les scores du membre, ses lignes dans chaque instantané, son
choix d'apparence, ses paliers et ses appartenances dans les ligues, et ses exclusions, puis retourne un `Erasure` qui
les compte. Les autres membres gardent leurs rangs dans les instantanés et leurs divisions ; les classements en cours
remontent, puisque le membre n'a plus de score.

`leagues` est vide quand `Leaderboards` ne reçoit aucun `Leagues`.

`ValkeyScoreStore` garde un index des scores de chaque membre. Effacer le membre vide cet index, y compris les entrées
dont le score n'est plus détenu : une écriture partielle venue d'une restauration ou d'une modification à la main ne
laisse aucune trace du membre. Seuls les scores encore détenus sont comptés.

Le journal d'activité est effacé par `tilttek/activity` : une reconstruction après un effacement ne trouve plus rien du
membre.

Deux choses restent à l'application. Les instantanés et les règlements déjà remis à un observateur (`snapshotTaken`,
`leagueSettled`) gardent la référence du membre là où l'application les a gardés. Et une projection ou un
`settlePeriod()` qui tourne pendant l'effacement peut réécrire un score, un palier ou une appartenance : effacez une fois
l'activité du membre effacée et aucun règlement en cours, ou effacez de nouveau après.
