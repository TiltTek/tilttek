# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Participant` | Who holds a credential of the game: participant, role, faction, age and waiver. |
| `Role` | What a participant comes as: `Player`, `NonPlayer` or `Staff`. |
| `Contract\Roster` | The participants of one game, by credential. |
| `Store\InMemoryRoster` | A roster held in memory. |
| `LarpAttributes` | What the entry rules read of the holder of a credential. |
| `EntryRules` | What a participant needs to pass one checkpoint; its expression and its refusals. |
| `EntryRulebook` | The rules of each checkpoint of a game. |
| `CheckinBundle\LarpCredentialAttributes` | The bundle's `CredentialAttributes`: `LarpAttributes` under `attributes['larp']`. |
| `CheckinBundle\RulebookAdmissionRules` | The bundle's `AdmissionRules`: the expressions of an `EntryRulebook`. |
| `EntryDesk` | Why the holder of a credential may not pass a checkpoint. |
| `EntryRefusal` | One reason a participant is kept out, and its explanation. |
| `SiteRegister` | The safety list, the attendance and every presence, read from the ledger. |
| `Presence` | A participant as the gates saw them. |
| `AttendanceAwards` | The experience award of a game to everyone who came. |
| `ExperienceAward` | One award: game, points, author, reason, instant and recipients. |
| `Progression\ExperienceJournal` | Writes an award to the journal of tilttek/activity, one activity for each participant, and takes one back. |
| `Progression\ExperienceSubjects` | The contract that tells whom the experience of the participants goes to. |
| `Progression\ExperienceSubject` | The member, and their character when a track follows characters. |
| `Progression\ExperienceReport` | What writing an award did, participant by participant. |
| `Exception\LarpCheckinExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLarpCheckin` | A value out of its shape or its bounds. |
| `Exception\AwardRefused` | An award to no one. |
