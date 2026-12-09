<!-- phil-dev source-sha256=1bb1a360085f926e23e206ff3e8cda2e43545de50aaca1172197ec5c9cd9d892 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\CosplayContestExceptionInterface` : l'attraper les attrape
toutes.

| Exception | Étend | Lancée quand |
|---|---|---|
| `InvalidCosplayContest` | `InvalidArgumentException` | Un concours, une division, une inscription, un ordre de passage, un bulletin ou une forme stockée sort de sa forme ou de ses bornes ; un refus de phil/poll ou de phil/proposal-review, en exception précédente. |
| `RegistrationRefused` | `DomainException` | Le concours ne prend pas une inscription maintenant. |
| `UnknownEntry` | `OutOfBoundsException` | Une inscription ou une division est demandée par un identifiant que le concours n'a pas. |
| `VoteRefused` | `DomainException` | Un vote du public va à une inscription hors du bulletin, ou vient d'un porteur pour sa propre inscription. |

## Messages

| Message | Cause |
|---|---|
| `The registrations of contest "spring" are open from 2027-03-01T14:00:00+00:00 to 2027-05-01T04:00:00+00:00.` | `register()` hors de la fenêtre. |
| `Contest "spring" already holds the entry "e-17".` | Une inscription inscrite deux fois. |
| `Contestant "u-201" is already part of 1 entries of contest "spring", the most it allows.` | Une personne dans trop d'inscriptions. |
| `Entry "e-17" asks 181 seconds on stage; division "master" gives 180 at most.` | Plus de temps de scène que la division n'en donne. |
| `Contest "spring" holds no division "elders".` | Une division inconnue. |
| `Contest "spring" holds no entry "e-99".` | Une inscription inconnue. |
| `Entry "e-4" moves within its division "master", from position 3 to 4.` | `moveTo()` hors du bloc de la division. |
| `The running order of contest "spring" splits the division "beginner".` | Un ordre stocké avec une division en deux blocs. |
| `Contestant "u-6" may not vote for their own entry "g1".` | Un vote pour sa propre inscription. |
| `A public vote of contest "spring" holds 100 entries at most, not 101; run a larger one by pairs.` | Un bulletin trop grand. |
| `entries[0].photos: one of none, contest, public.` | Une forme stockée hors de sa forme, avec sa place. |
