# Testing

## The tests of the package

The bundle has no tests yet: they come before its first version.

## Testing your services

Use a SQLite database in memory: the schema tool of the ORM makes the tables.

- `ContestAccess`: a visitor gets `null` from `member()`, two accounts never share an identifier, and `organizes()` refuses
  a member who runs another contest only.
- `ContestantDirectory`: `companions()` leaves out a closed account and who did not agree to be found; `names()` never gives
  an e-mail address.
- `BadgeReader`: a changed code gives `null`, and two codes of one badge give the same identifier.
- `MusicLibrary`: two files never share a reference, and `forget()` accepts one already gone.
