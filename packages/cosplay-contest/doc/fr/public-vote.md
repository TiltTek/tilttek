<!-- phil-dev source-sha256=22e290ff696069bf892281bf520e493cdad02bd3ac70a2aee0099862064ad2f5 -->
# Le vote du public

```php
use Tilttek\CosplayContest\PublicVote;

$ballot = PublicVote::onStage($order);                 // the entries that went on stage
$ballot = PublicVote::of($registrations, 'master');    // or the registered entries, of one division or of all

$vote = $ballot->vote('badge-4471', 'e-17', holder: 'u-305'); // checked, then kept by the application
$count = $ballot->count($votes);

$count->winners();         // the entries in first place, several when tied
$count->result;            // the Result of phil/poll: ballots, standings, places
$count->repeated;          // later votes of a badge, left out
$count->offBallot;         // votes for an entry no longer on the ballot, left out
```

- Un bulletin compte 2 à 100 inscriptions ; un plus grand se mène mieux par paires, avec le vote par paires de
  phil/proposal-review.
- `vote()` vérifie le badge, l'inscription au bulletin et, quand l'application sait qui porte le badge, que ce
  porteur n'est pas l'un de ceux de l'inscription ; il refuse par `VoteRefused`.
- Un vote par badge : `count()` lit les votes une fois, dans l'ordre donné, et compte le premier vote de chaque badge.
  L'application garde les votes, idéalement sous une clé unique sur le badge, et décide comment un vote lui arrive —
  un code QR sur le badge, un formulaire.
- Le décompte est le décompte des choix de phil/poll : la note d'une inscription est son nombre de votes, et les
  inscriptions à égalité partagent leur place.
- Qui porte un badge, et si un vote reste anonyme, appartiennent à l'application.
