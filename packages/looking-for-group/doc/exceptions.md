# Exceptions

Every exception of the library, and of `tilttek/looking-for-group-bundle`, implements
`Exception\LookingForGroupExceptionInterface`: catch it to catch them all. The steps the bundle leaves to
`phil/matchmaking-bundle` throw that bundle's exceptions and those of `phil/listings`: `ParticipationRefused`,
`UnknownListing`, `InvalidListing`, `ForbiddenTransition`, and, for an application, `ResponseRefused` and
`UnknownKind`.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidPost` | Seats are out of 1 to 20; a slot's day is out of 1 to 7, a time is not `HH:MM` or a slot does not end after it starts; an availability has no slot or more than 28; a system key or a language is not one, or there are more than 8 of them, or none in a post; a minimum overlap is out of a week; a limit is out of 1 to 100; a template key is not one, or a template describes players; an application message is blank, not UTF-8 or past 1 000 characters; a reverse request names no system; a Discord tag is not a snowflake, or a link is not in https. Extends `InvalidArgumentException`. | `A table or a group has 1 to 20 seats; 21 is out of bounds.` |
| `Exception\UnknownSystem` | A post, an edit or a search of the bundle names a system the application's `Systems` do not hold. Extends `DomainException`. | `The game system "pbta" is not one the application knows.` |
| `Exception\SafetyToolRequired` | The site's `SafetyToolPolicy` is `Required` and a table, posted or edited, names no safety tool. Extends `DomainException`. | `This site asks every table to name at least one safety tool.` |
