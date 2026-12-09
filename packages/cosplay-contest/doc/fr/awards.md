<!-- phil-dev source-sha256=edcd2c56b36f78c82725dc747c00c1a8cda55027bf2b3ee727d0b99733db1074 -->
# Les prix

```php
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Jury;

$awards = Awards::decide(
    $registrations,
    [
        'beginner' => $board->standings(Jury::campaignId($contest, 'beginner')),
        'master' => $board->standings(Jury::campaignId($contest, 'master')),
    ],
    $publicVote->count($votes),
    bestInShow: true,
);

foreach ($awards as $award) {
    // $award->kind, $award->division, $award->entries, $award->score
}
```

- Seule une inscrite de la division, avec une note et assez de notes selon la politique de la campagne, est classée.
- Le meilleur du concours est la meilleure note de toutes les divisions ensemble ; il laisse les prix de sa division
  aux autres. `bestInShow: false` ne donne pas de meilleur du concours, et chaque division garde son meilleur.
- Chaque division, dans l'ordre du concours, a un gagnant, puis un second, quand elle a des inscriptions classées.
- Le prix du public est la première place du vote du public ; sa note est le nombre de votes.
- Les inscriptions à égalité partagent leur prix, dans l'ordre des classements.
- Les prix viennent dans cet ordre : meilleur du concours, gagnant puis second de chaque division, prix du public.
- Des classements pour une division que le concours n'a pas sont refusés par `UnknownEntry`.

| `AwardKind` | Note |
|---|---|
| `BestInShow` | Celle du jury, de 0 à 1. |
| `DivisionWinner` | Celle du jury, de 0 à 1. |
| `DivisionRunnerUp` | Celle du jury, de 0 à 1. |
| `PeoplesChoice` | Le nombre de votes. |
