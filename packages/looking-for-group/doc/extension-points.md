# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the details of the posts | Implement `Contract\TableDetailsStore`, keyed by the listing's identifier; `getMany()` reads the details of the posts a search found at once and leaves out those it does not hold. Delete the details with their listing. `tilttek/looking-for-group-bundle` ships one in Doctrine DBAL. |
| Keep the messages of applications | Implement `Contract\ApplicationMessages`, keyed by the response's identifier. Show a message to the applicant and to the post's author only. |
| Ask tables for a safety tool | Choose a `SafetyToolPolicy`: `Recommended` by default; `suggests()` tells the form, `expect()` refuses a table without a tool. |
| Announce a post on Discord | Build a `Discord\ForumAnnouncement` and send its `payload()` as JSON to the forum's webhook with the application's HTTP client. |
| Search listings of the application's own | Give `TableDetails::criteria()` to its listings of `phil/listings`, and compare the weeks with `Availability::overlapWith()`. |

The criteria names `lfg.kind`, `lfg.system`, `lfg.language`, `lfg.seats`, `lfg.beginners`, `lfg.safety`, `lfg.format`
and `lfg.template` are part of the behaviour: listings stored with them are found by them, and a change would be told
in the CHANGELOG.
