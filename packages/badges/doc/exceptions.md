# Exceptions

Every exception of the library implements `Tilttek\Badges\Exception\BadgesException`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidBadge` | `InvalidArgumentException` | A badge, criterion, tier, set, catalog, progress, award, profile, rarity scale or application name does not hold together, an archived badge awarded by hand, or a held badge left out of the next catalog; the message says what is wrong |
| `UnknownBadge` | `OutOfBoundsException` | A code the catalog does not hold, or a draft asked for outside the team: `No badge is named "gold".` |
| `UnknownBadgeSet` | `OutOfBoundsException` | A set code the catalog does not declare: `No set of badges is named "season-1".` |
| `NotEarned` | `DomainException` | A badge the member has not earned is shown, featured, worn, shared or issued: `member:44 has not earned the badge "gold".` |
| `AccessDenied` | `RuntimeException` | Another application reads a member's badges without their consent: `member:44 has not allowed "portfolio" to read their badges.` |
| `AwardConflict` | `RuntimeException` | Other awards made at the same moment took the number of a repeatable badge awarded by hand at every attempt: `The badge "games" could not be awarded by hand to member:44: other awards took its number 5 times in a row.` |

`BadgeSets` lets the exceptions of `tilttek/sets` through: `DefinitionConflict` when a set changed without a new version,
`UnknownSet` when a set was never defined.
