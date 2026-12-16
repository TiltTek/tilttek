# Following a quest

## Admission

- **`Automatic`** — every member follows the quest as soon as it is open, without asking; all their activity in the
  occurrence counts.
- **`OnAcceptance`** — only the activity after the member accepted the quest counts, and only the activity of members
  who accepted it is kept.

A team quest and a duel are always joined by acceptance: the first under a team the member belongs to, the second
when a member accepts a challenge.

```php
$quests = new Quests($evaluator, $clock, $teamMembership);
$quests->accept($member, 'winter-reading');
$quests->accept($member, 'raid', ResourceReference::of('team', 'red'));
$quests->abandon($member, 'winter-reading');
```

Accepting is refused when the quest is a duel, closed, not drawn for the member today, locked behind the quest it
follows, accomplished already in its occurrence, a team quest without a team or another quest with one, or a team quest
that starts together before it started. Accepting a quest followed already returns the enrolment as it is; a team
member who wants another team abandons the quest first.

### Time limit

A quest accepted may give each member a time from their acceptance — *three games in seven days* —, as an ISO 8601
duration, `time_limit: P7D`: their activity after it no longer counts, and `Enrolment::deadline()` says when it runs
out. A member whose time ran out sees the quest `Expired`; accepting it again starts over from that moment, without what
the earlier attempt counted. On a team quest each member's time runs from their own acceptance; on one that starts
together, from the start, the same for all. A quest followed automatically, and a duel — which lasts its own length —,
take no time limit.

### Starting together

A team quest declared `together: true` starts once every member its leader invited has answered:

```php
$quests->invite($leader, 'raid', $red, [$ada, $bea]); // the leader accepts by inviting
$quests->respond($ada, 'raid', true);
$quests->respond($bea, 'raid', false);                 // every invitee answered: the raid starts now
$quests->start($leader, 'raid');                       // or the leader starts it without waiting
$quests->gathering('raid', $red);                      // the invitations and when it started
```

At the start, the members who accepted follow the quest from the same moment; until then, nobody's activity counts and
an invitee sees it `Gathering`. Inviting again adds members and keeps the answers given; an invitee answers once.
After the start, an invitee who accepts late, or a member of the team who was not invited, joins it from that moment,
the latter by accepting it. Inviting is refused for a quest that does not start together, closed, locked or accomplished
already for the team, when the leader or an invitee does not belong to the team, when another member leads it, when it
started, and for an invitee invited under another team or who follows it already; nothing is kept then. The team's
start is its first acceptance, so a quest that comes back keeps it from one occurrence to the next.

Before the start, the leader hands the lead to an invitee of the team who accepted:

```php
$quests->handOver($leader, 'raid', $ada); // Ada invites and may start it now; the former leader stays in
```

It is refused for a quest that does not start together, closed or started already, when the member does not lead it,
and when the other member did not accept an invitation of the same team or no longer belongs to it. An erased leader
does not block the gathering either: the lead passes to the invitee who accepted first, or to the next who accepts
([Erasure](erasure.md)).

An invitation outlives the membership it was given under, so the membership is checked again when it is used: an invitee
who left the team can no longer accept — declining stays open —, a leader who left it can no longer start the quest nor
hand its lead over, and at the start only the members who accepted and still belong to the team follow it. The
invitations are kept as they are, and the enrolments already made stay.

### Team membership

Before a member joins a team quest under a team — each time they accept it again, answer yes to an invitation, or start
it as leader, and for each invitee at the start —, `Quests` asks the `TeamMembership` it was given whether the member
belongs to that team, and refuses the quest with `QuestRefused` when they do not. The application implements it over its
own records of the teams, on the server: the team a request names is never taken as proof. Without one, `Quests` uses
`NoTeamMembership`, under which no member belongs to any team, so a team quest is never joined by default.

```php
use Phil\Resource\ResourceReference;
use Tilttek\Quests\Contract\TeamMembership;

final readonly class GuildMembership implements TeamMembership
{
    public function __construct(private GuildRepository $guilds)
    {
    }

    public function isMember(ResourceReference $member, ResourceReference $team): bool
    {
        return 'guild' === $team->key && $this->guilds->hasMember($team->id, $member->toString());
    }
}
```

A member who leaves the team keeps the enrolment they had; the application abandons it for them when they leave.

## Abandonment

Abandoning stops the member's activity from counting from that moment. Abandoning a quest followed automatically
writes an enrolment for it; accepting it again takes it up with everything it counted. Abandoning a quest accepted, then
accepting it again, counts from the new acceptance. An accomplished quest can no longer be abandoned.

## Where a quest stands

`Quests::status($member, $code)` reads a `QuestStatus`: the quest, its `QuestState`, its occurrence open now, the
progress of its subject — the member, the member's team or the community —, the completion that accomplished it, and
the team.

| State | When |
|---|---|
| `Closed` | Not open now, and not accomplished in its last occurrence |
| `Locked` | Open, but the quest it follows is not accomplished yet |
| `Available` | Open, waiting for the member to accept it — or to join it under a team; a duel open now |
| `UnderWay` | Followed, its steps advancing |
| `Gathering` | Invited to a team quest that starts together, which waits for an answer or its leader |
| `Expired` | The member's time limit ran out before they accomplished it |
| `Abandoned` | The member gave it up |
| `Completed` | Accomplished in its current occurrence — or in its last one, once closed |

`Quests::board($member)` reads the status of every quest but the duels; `Quests::completions($subject)` reads the
journal of the quests a member, a team or the community accomplished.
