# Reference

| Type | Role |
|---|---|
| `Badge` | A recognition: code, texts, image, criterion, repeatable, hidden, revocable, tier, set, archived, draft |
| `Tier` | The series and rank of a badge |
| `BadgeSet` | A set of badges completed together: code, version, additional, tiers and rewards of `tilttek/sets` |
| `Catalog` | The application's badges and sets, their leaves by path, their series, the verbs they read, the definitions of the sets |
| `Progress` | How far a member is towards a badge |
| `Standing` | A badge, a member's progress and how many times they hold it |
| `Contribution` | What one activity brought to one criterion of one badge |
| `Award` | A badge a member holds, with its number, moment, cause and whether it was awarded by hand |
| `Profile` | What a member shows: badges, showcase, title |
| `Showcase` | What anyone may see of a member's badges |
| `Erasure` | What erasing a member removed |
| `Evaluator` | Reads a member's progress from the contributions and the measures |
| `BadgeProjection` | The projection of `tilttek/activity` that awards and withdraws the badges |
| `Badges` | What the application calls: awards, progress, profile, showcase, sharing, consents, erasure |
| `BadgeSets` | The sets of badges defined in `tilttek/sets`, a member's progress in them, the completion of the catalog |
| `SetRecorder` | The observer that records the set of each badge the projection awards |
| `Census`, `Rarity`, `RarityScale` | The rarity of each badge among the active members, and the check before a badge leaves the catalog |
| `Claims`, `Claim`, `ClaimKind`, `ClaimStatus` | The review queue of requests and nominations, and its claims |
| `Unlocks`, `PointsPrice`, `Unlock` | Badges against earned points, by a gesture or automatically |
| `ScanCodes`, `ScanWindow`, `Scanned` | Badges given by a code scanned at an event, the dates of the code, and what it brought |
| `Gallery` | The public catalog and the members who show a badge |
| `Comparisons`, `Comparison` | Comparing the badges two friends show |
| `Contract\Team` | Who tries the draft badges |
| `Contract\ClaimStore` | Where the claims wait for a decision |
| `Contract\Wallet` | The points a member earned, and their spending |
| `Contract\Friends` | The site's circle of friends |
| `Contract\Earners` | The members who show a badge |
| `Contract\Holders` | How many members are active, and how many hold a badge |
| `AwardObserver` | Told when a badge is earned or withdrawn |
| `Measures` | The values the application measures for its members |
| `ShareChannel` | Where a member shares an achievement |
| `Criterion\Criterion`, `Criterion\Leaf`, `Criterion\Reading` | A criterion, a criterion that reads activity, what a member's activity brought |
| `Criterion\Scope` | The verbs, context and period a leaf reads |
| `Criterion\Count`, `Total`, `Streak`, `Measure`, `Manual`, `AtLeast` | The kinds of criterion |
| `Criterion\CriterionReader` | A criterion from plain values |
| `Store\ProgressStore`, `AwardStore`, `ProfileStore`, `GrantStore` | Where the library keeps its state |
| `Store\InMemory*Store`, `Store\InMemoryHolders` | The stores and the counts in memory |
| `Exception\BadgesException` and its exceptions | See [Exceptions](exceptions.md) |
