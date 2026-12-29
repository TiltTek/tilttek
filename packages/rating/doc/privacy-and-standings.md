# Privacy and standings

A rating compares a member with others, and a public comparison puts pressure on them. The library therefore keeps
every rating **private by default**: the member sees their own; nobody else does until the member chooses otherwise.

## Publishing

```php
$ratings->publish('chess', 'member-1042');   // the member's rating of chess appears in the standings
$ratings->hide('chess', 'member-1042');      // and leaves them
```

The visibility is chosen game by game, and only by the member: the application calls `publish()` from the member's own
action, never on their behalf. A member may publish before their first rated game; their rating then appears once they
play one.

## The standings

```php
$ratings->standings('chess', limit: 100);    // list<MemberRating>, 1 to 1 000
```

The standings list the public ratings of members with at least one rated game, the highest score first — the Elo
rating, or the conservative estimate of a skill —, then by member. A private rating never appears, nor a count of the
members who keep theirs private.

## Provisional ratings

A rating after a few games says little: one lucky win would put a member at the top. `isProvisional($rating)` is true
while the member has played fewer rated games of the game than `provisionalGames` asks for, 10 by default
(`Ratings::PROVISIONAL_GAMES`), or while the system finds the rating uncertain: an OpenSkill skill whose deviation is
above `provisionalSigma`, when one is set. Elo has no measure of its own, so its ratings are provisional by their games
alone; `provisionalGames: 0` leaves the games out.

```php
$chess = new Ratings($store, new EloSystem(), provisionalGames: 20);
$chess->isProvisional($chess->rating('chess', 'member-1042'));   // shown as "1 512?"
$chess->standings('chess', 100, provisional: false);             // the provisional ratings left out
```

A page marks a provisional rating beside its score, as a question mark. `standings()` lists them by default; with
`provisional: false`, it leaves them out and still gives up to `$limit` members, reading further down the standings when
the system leaves some out, up to `Ratings::MAX_STANDINGS` ratings read.

## Showing a rating

`MemberRating::value()` is the score to two decimals; `$games`, `$peak` and `$lastResult` tell how many rated games,
the highest score reached and the last result counted. Show a private rating to its member alone, and a change — the
`RatingChange` of `record()` — on the member's own page. A friendly game, played outside the ratings, is there for the
members who do not want to be rated at all.

In an Elo duel, a member who knows their rating before and after the game, and K, can work out their opponent's exact
rating, even a private one: with a K of 20, a win at 1 500 that gives 12 points tells of an opponent at about 1 570.
While an opponent's rating is private, show neither the change nor the new rating right after the game: update what the
member sees after several games. With more players, or with OpenSkill, the change still says something of the others.

## Export and erasure

```php
$ratings->export('member-1042');   // every rating of the member, whatever the game
$ratings->forget('member-1042');   // erased
```

`forget()` erases the member's ratings; the results stay in their source, whose erasure of the member is the source's
own. Erase the member from the source of results first, then call `forget()`: a replay between the two would rate them
again.

With `phil/privacy-bundle`, an eraser of the application does it. The bundle runs the erasers in the order of their
module names, so `tilttek_rating` comes after `tilttek_play_log`; name a source of your own so that it comes first too:

```php
final readonly class RatingEraser implements PersonalDataEraser
{
    public function __construct(private Ratings $ratings)
    {
    }

    public function module(): ModuleName
    {
        return ModuleName::fromString('tilttek_rating');
    }

    public function erase(DataSubject $subject): ErasureReport
    {
        $this->ratings->forget('member-'.$subject->value);   // the identifier the results are recorded with

        return ErasureReport::of('tilttek_rating', ['app_rating' => ErasureEffect::Deleted]);   // your table
    }
}
```
