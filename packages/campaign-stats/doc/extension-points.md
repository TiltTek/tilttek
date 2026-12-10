# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Read a campaign where it is kept | Implement `Contract\CampaignSource` over the play log, the scheduler, the progression and the dice of the application; yield only what falls within the period. |
| Merge two sources of sessions | Yield the sessions of both under the same identifiers: a session yielded twice counts once, as first yielded, so yield the more complete source first. |
| Bound a request | Pass a lower bound than 10 000 to `CampaignStatistics`, and show `truncated` to the reader. |
| Build a campaign's recap | Read `milestonesOf(MilestoneKind::Highlight)` and the other milestones, in their order. |
| Show a player their luck | Call `luckOf()` with the member signed in as both viewer and player; never with another viewer. |
| Translate the figures | Format the numbers, the dates and the rates in the application, with the reader's locale. |
