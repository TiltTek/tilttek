# Exceptions

Every exception of the library implements `Exception\LarpCheckinExceptionInterface`: catch it to catch them all.

| Exception | Thrown when |
|---|---|
| `InvalidLarpCheckin` (`InvalidArgumentException`) | A participant, an entry rule, a rulebook, a roster or an award is out of its shape or its bounds, or a stored form is not one the library writes. The message of a stored form names the place first: `checkpoints[0].rules.waiver: true or false.` |
| `AwardRefused` (`DomainException`) | An award would give experience to no one: nobody of the roles named came in. |

`LarpAttributes` and `EntryDesk` let `RulesQuizRefused` of tilttek/larp-rules-quiz through when the quiz they are given
does not exist. In the bundle, a rule that fails refuses the credential: a door closes rather than opens on a mistake.
