# Privacy

When `phil/privacy-bundle` is installed, the bundle registers the module `tilttek_badges`, both exporter and eraser.
The data subject 44 is the member `member:44` — the kind is `privacy.member_kind`.

**The export** lists the member's awards, the badges they show, their showcase, their title, the applications they
allowed to read their badges and the contributions of their activity; nothing when the member has none of them.

`grants` holds each application the member allows, with the date of the consent.

`contributions` holds what each activity brought to each badge: its criterion, quantity and moment. The badges not
earned yet are there, with the code of a hidden one: these are the member's data. A `measure` criterion keeps nothing:
its value is the application's to export.

**The erasure** deletes the member's awards, the contributions of their activity, their profile and their consents:

| Table | Effect |
|---|---|
| `tilttek_badges_award` | Deleted |
| `tilttek_badges_contribution` | Deleted |
| `tilttek_badges_profile` | Deleted |
| `tilttek_badges_grant` | Deleted |

The activity itself is erased by `tilttek/activity-bundle`'s own module.

The [scan codes](scan-codes.md) keep nothing more in the database than the award. A visitor's code waits in their
session, and the count of the codes that gave nothing in the cache, under a hash of the member or of the address, until
the window ends.

## Requests and nominations

Register the store of the claims as the service `Tilttek\Badges\Contract\ClaimStore`: without it, the module knows
nothing of them, and the application erases them with `Claims::erase()`. With it, the export gains four lists:

| Key | What it holds |
|---|---|
| `requests` | The member's requests: badge, text, evidence, state, decision and answer |
| `nominations_received` | The nominations of the member, the same without the evidence |
| `nominations_made` | The nominations they made: badge, text and state |
| `decisions_made` | The claims they decided: badge, state and moment |

No list names the other person: who nominated, was nominated or decided. A text written freely may name someone.

The erasure deletes the claims the member made or received, and writes `erased:member` as the reviewer of those they
decided: the report names them `claims` and `claims.reviewer`. The file named by the evidence is the application's to
delete: read the claims with `ClaimStore::ofMember()` before the erasure.
