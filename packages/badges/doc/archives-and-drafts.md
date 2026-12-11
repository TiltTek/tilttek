# Archives and drafts

A badge goes through three states: a draft the team tries, a published badge, and an archived badge that is no longer
awarded. `Badge::isPublished()` is true for the second only; a badge is never a draft and archived at once.

## Archiving rather than removing

```php
new Badge('season-1-champion', 'badges.champion', $criterion, archived: true);
// or, from plain values: 'season-1-champion' => ['archived' => true, ...]
```

An archived badge:

- is no longer awarded, by the activity or by hand — `Badges::award()` throws `InvalidBadge`;
- stays with those who hold it, who may still show it, feature it in their showcase and wear it as their title;
- is left out of the overview of the members who do not hold it;
- is no longer required by its set, from the set's next version on;
- keeps its rarity.

A cancellation of the activity still withdraws a revocable archived badge whose target is no longer reached, and
awards none of it.

Removing a badge from the catalog takes it from those who hold it. `Census::assertRemovable()` checks the catalog that
replaces the current one, and refuses it while a badge it leaves out is held: archive that badge instead.

```php
$census->assertRemovable($nextCatalog); // InvalidBadge: The badge "x" is held by 3 members: archive it rather than remove it.
```

## Drafts, for the team

```php
new Badge('winter-quest', 'badges.winter', $criterion, draft: true);
```

A draft badge exists for the members of the team only. The application says who they are through `Contract\Team`,
given to `BadgeProjection` and to `Badges`:

```php
final class Staff implements \Tilttek\Badges\Contract\Team
{
    public function includes(ResourceReference $member): bool
    {
        return $this->roles->has($member, 'ROLE_BADGE_TESTER');
    }
}
```

A draft badge is earned by the activity, and awarded by hand, to a member of the team only; it is in their overview
and its progress is theirs to read. To anyone else, `Badges::progress()` and `award()` answer as for a badge the
catalog does not hold. A draft is shown in no showcase, required by no set and has no rarity. Without a team, no one
earns a draft.

Publishing a draft is removing `draft`: the activity recorded before by members outside the team is not counted, until
a rebuild of the projection replays it.
