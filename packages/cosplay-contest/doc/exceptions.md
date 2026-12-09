# Exceptions

Every exception of the library implements `Exception\CosplayContestExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidCosplayContest` | `InvalidArgumentException` | A contest, a division, an entry, a running order, a ballot or a stored form is out of its shape or its bounds; a refusal of phil/poll or phil/proposal-review, as its previous exception. |
| `RegistrationRefused` | `DomainException` | The contest does not take an entry now. |
| `UnknownEntry` | `OutOfBoundsException` | An entry or a division is asked by an identifier the contest does not hold. |
| `VoteRefused` | `DomainException` | A public vote is for an entry off the ballot, or by a contestant for their own entry. |

## Messages

| Message | Cause |
|---|---|
| `The registrations of contest "spring" are open from 2027-03-01T14:00:00+00:00 to 2027-05-01T04:00:00+00:00.` | `register()` outside the window. |
| `Contest "spring" already holds the entry "e-17".` | An entry registered twice. |
| `Contestant "u-201" is already part of 1 entries of contest "spring", the most it allows.` | A person in too many entries. |
| `Entry "e-17" asks 181 seconds on stage; division "master" gives 180 at most.` | More stage time than the division gives. |
| `Contest "spring" holds no division "elders".` | An unknown division. |
| `Contest "spring" holds no entry "e-99".` | An unknown entry. |
| `Entry "e-4" moves within its division "master", from position 3 to 4.` | `moveTo()` outside the block of the division. |
| `The running order of contest "spring" splits the division "beginner".` | A stored order with a division in two blocks. |
| `Contestant "u-6" may not vote for their own entry "g1".` | A vote for one's own entry. |
| `A public vote of contest "spring" holds 100 entries at most, not 101; run a larger one by pairs.` | Too large a ballot. |
| `entries[0].photos: one of none, contest, public.` | A stored form out of its shape, with its place. |
