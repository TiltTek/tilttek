# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Contest` | A contest: its divisions in order, its registration window, the entries a person may be part of, the stage changeover. |
| `Division` | A division: its label, its capacity, the seconds an entry has on stage; `byExperience()`. |
| `Entry` | An entry: its contestants, character, work, stage time, music and photos; `photosShown()`, `photosPublished()`. |
| `PhotoConsent` | What an entry allows of its photos: none, within the contest, published. |
| `Registrations` | The entries of a contest, registered or waitlisted; `register()`, `withdraw()`, `restore()`. |
| `Status` | Registered or waitlisted. |
| `RunningOrder` | The order the registered entries go on stage; `draw()`, `of()`, `slots()`, `moveTo()`, `scratch()`. |
| `Slot` | The place of an entry in the order: its position, the second it starts, its seconds on stage. |
| `Jury` | The campaigns of phil/proposal-review: `criteria()`, `policy()`, `campaignId()`, `campaign()`, `proposals()`. |
| `PublicVote` | The ballot of the public: `of()`, `onStage()`, `vote()`, `count()`. |
| `Vote` | One vote: the badge and the entry. |
| `PublicVoteResult` | The count: the `Result` of phil/poll, the votes left out, `winners()`. |
| `Awards` | `decide()`: the awards from the standings and the public vote. |
| `Award` | One award: its kind, its division, the entries that share it, its score. |
| `AwardKind` | Best in show, division winner, division runner-up, people's choice. |
| `ContestCodec` | The stored forms of registrations and of a running order. |
| `Exception\CosplayContestExceptionInterface` | Every exception of the library. |
| `Exception\InvalidCosplayContest` | A value out of its shape or its bounds. |
| `Exception\RegistrationRefused` | An entry the contest does not take now. |
| `Exception\UnknownEntry` | An unknown entry or division. |
| `Exception\VoteRefused` | A public vote the contest does not take. |
