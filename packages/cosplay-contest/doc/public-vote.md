# The public vote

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

- A ballot holds 2 to 100 entries; a larger one is better run by pairs, with the pairwise voting of
  phil/proposal-review.
- `vote()` checks the badge, the entry on the ballot, and, when the application knows who holds the badge, that the
  holder is not one of the entry's contestants; it refuses with `VoteRefused`.
- One vote a badge: `count()` reads the votes once, in the order given, and counts the first vote of each badge. The
  application keeps the votes, ideally under a unique key on the badge, and decides how a vote reaches it — a QR code
  on the badge, a form.
- The count is the count of choices of phil/poll: an entry's score is its number of votes, and entries tied share
  their place.
- Who holds a badge, and whether a vote stays anonymous, belong to the application.
