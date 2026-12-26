# Testing

## The tests of the package

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs the services on a SQLite database in memory, without a kernel. In the monorepo,
Infection holds it at 100 % of covered mutants.

The functional suite, under `tests/Functional`, opens every page in a small application, in English and in French: for
a visitor, a member, a judge and an organiser, from the registration to the awards, with the forms cut short or made by
hand.

The integration suite, under `tests/Integration`, runs the store on MySQL and PostgreSQL, with several requests at the
same instant for the last place and for the vote of one badge. Set `TILTTEK_COSPLAY_CONTEST_TEST_MYSQL_URL` and
`TILTTEK_COSPLAY_CONTEST_TEST_POSTGRESQL_URL` to databases it may empty; without them, it is skipped. MariaDB has no
server in this suite: only its collation is tested.

## Testing your services

Use a SQLite database in memory: the schema tool of the ORM makes the tables.

- `ContestAccess`: a visitor gets `null` from `member()`, two accounts never share an identifier, and `organizes()`
  refuses a member who runs another contest only.
- `ContestantDirectory`: `companions()` leaves out a closed account and who did not agree to be found; `names()` never
  gives an e-mail address.
- `BadgeReader`: a changed code gives `null`, and two codes of one badge give the same identifier.
- `MusicLibrary`: two files never share a reference, and `forget()` accepts one already gone.
