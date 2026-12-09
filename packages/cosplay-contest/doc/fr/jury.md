<!-- phil-dev source-sha256=95607eb65ddc41908998929d4772787fb626974a9ea6e756c0f3a107e78e88af -->
# Le jury

Le jury note sur phil/proposal-review : une campagne par division, dont les propositions sont les inscrites de la
division et les auteurs leurs porteurs. Un juge n'est donc jamais appelé à noter une inscription dont il fait partie,
et phil/proposal-review le refuse s'il essaie.

```php
use Phil\ProposalReview\Phase;
use Phil\ProposalReview\PhaseWindow;
use Phil\ProposalReview\Schedule;
use Tilttek\CosplayContest\Jury;

$schedule = new Schedule([
    new PhaseWindow(Phase::Review, $prejudging, $showEnds),
    new PhaseWindow(Phase::Deliberation, $showEnds, $ceremony),
]);

$campaigns->save(Jury::campaign($contest, 'master', $schedule));

foreach (Jury::proposals($registrations, 'master') as $proposal) {
    $proposalStore->save($proposal);
}

$board->review(Jury::campaignId($contest, 'master'), 'e-17', 'judge-2', $scores);
$standings = $board->standings(Jury::campaignId($contest, 'master'));
```

- La campagne d'une division porte le nom du concours et de la division, joints par un point : `spring.master`.
- Le pré-jugement de la confection, avant le spectacle, et les notes du passage sur scène tombent tous deux dans la
  phase de revue.
- `Jury::criteria()` est la grille habituelle : la confection pèse 3, la fidélité au personnage 2, la présentation sur
  scène 1, chacune de 0 à 10. Un concours passe ses propres critères à `Jury::campaign()` quand ses règles diffèrent.
- `Jury::policy()` est la politique habituelle : pas à l'aveugle, puisque les juges voient les porteurs sur scène ;
  trois notes par inscription, leur moyenne ; aucun juge ne voit les notes des autres ; chaque juge peut noter chaque
  inscription. Un concours passe sa propre `ReviewPolicy` quand il assigne les juges ou veut la médiane.
- Un refus de phil/proposal-review, comme l'absence de critères, est lancé en `InvalidCosplayContest`, son message
  gardé.

Pour un grand vote du public où personne ne voit toutes les inscriptions, le vote par paires de phil/proposal-review
tourne sur la même campagne : chaque votant voit deux inscriptions et en choisit une.
