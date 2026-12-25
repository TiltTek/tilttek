# Looking for group

`Application\LookingForGroup` posts and searches through `Matchmaking` of `phil/matchmaking-bundle`; `Domain\TableSearch`,
`Domain\TableMatch` and `Domain\OnboardingAnswers` are what it takes and gives. The values of a post and of a week —
`TableDetails`, `Seats`, `Availability` — are those of `tilttek/looking-for-group`, whose
[Posts and weeks](https://github.com/TiltTek/looking-for-group/blob/main/doc/posts-and-weeks.md) gives their bounds.

## Posting

A post is a listing of `phil/listings`, drafted by `LookingForGroup::post()` with its title, its place and its
minimum age, and `TableDetails` that say the game:

```php
use Phil\Listings\ListingId;
use Phil\Listings\Location;
use Phil\Listings\Title;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\TableSafety\SafetyTool;

$lookingForGroup->post(ListingId::of('T-1'), $gameMaster, Title::of('Curse of the dragon'), new TableDetails(
    PostKind::Table,
    systems: ['srd-5.2'],
    languages: ['fr', 'en'],
    seats: Seats::of(3),
    forBeginners: true,
    safetyTools: [SafetyTool::XCard, SafetyTool::LinesAndVeils],
    availability: $week,
), Location::area('Montréal', '123 rue Saint-Denis'));
```

The values a search filters on become the criteria of the listing, and the details are saved in the store under the
listing's identifier. `LookingForGroup::edit()` changes both together and keeps the acceptance mode unless it is given
one. Submitting, extending, closing, responding, accepting and the sweep are steps of `Matchmaking`, called on it
directly; the safety tools a site asks for, templates, the reverse request and applications are in
[Tables and campaigns](tables-and-campaigns.md).

## Searching

`LookingForGroup::search()` takes a `TableSearch`: the kind sought and the place, then, each optional, the systems
and the languages of which a post plays at least one, the seats, posts for beginners only, the safety tools of which a
table uses at least one, an availability, the minimum overlap — an hour by default, 1 to 10 080 minutes —, the limit,
20 by default, 1 to 100, a format and a template key. The bundle checks the participation of the searcher, the blocks,
the minimum age and the expiry as for any search for partners, and never shows the searcher their own posts. A regional
language meets its base language: a search in `fr` finds a post in `fr-ca`, and the other way round.

It returns `TableMatches`, which iterates and counts the posts found, with `isEmpty()` and `$partial`. Each `TableMatch`
holds the listing as the searcher may see it — no author, no exact place —, its details, and the
minutes of the week the searcher and the post share when both gave an availability. A listing of the kind without
details in the store is not a post, and is left out.

## Ranking by weeks

When the searcher gives an availability, a post that gives one too is kept only if they share the minimum overlap; the
posts come by shared minutes, the newest first among equals, and the posts without an availability last. The bundle
reads at most 100 matches before the weeks are compared, so that a search stays bounded, and the details of all of them
in one read of the store. Without an availability, the posts come newest first.

When it had 100 matches to compare, older posts may fit without being found: `$partial` is true, and the page says so,
above all when nothing was found, and suggests a narrower search. It is true as well when listings without details, those
of an erased member, took places among the ones read. `phil/matchmaking-bundle` itself reads the 1 000 newest
posts of the place, a bound it does not report.
