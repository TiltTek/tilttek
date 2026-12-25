# Testing

## The tests of the package

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel or a server: the services on one SQLite database in memory, the
store against the same contract as that of the library in memory, the forms, and each option of the configuration. In the
monorepo, Infection holds it at 100 % of covered mutants, the controllers aside.

The functional suite, under `tests/Functional`, covers the controllers in a small application with the recipes of
`phil/ux-kit-bundle`: each route for a visitor, a stranger, a player, a substitute and a game master, the forms without
their token or made by hand, the calendar file, and every page in English and in French.

The integration suite, under `tests/Integration`, runs the store and changes made at once from two connections on MySQL
and PostgreSQL: set `TILTTEK_SESSION_SCHEDULER_TEST_MYSQL_URL` and `TILTTEK_SESSION_SCHEDULER_TEST_POSTGRESQL_URL` to
databases it may empty; without them, it is skipped.

## Testing your services

Use a SQLite database in memory: the schema tool of the ORM makes the six tables. Replace the service `clock` by a
`Symfony\Component\Clock\MockClock` to set the time: a session is past, an absence late and a reminder due by that clock.

The first thing to check in an application is its `SessionAccess`: a visitor gets `null` from `member()`, and two accounts
never share an identifier. Then its `CampaignDirectory`: `runBy()` gives nothing to a member who runs no campaign, and
`members()` never gives the members of another campaign.

Then its `ReminderSender`: it throws when the reminder did not go, and writes the time in the time zone of `startsAt`.

A listener that throws does not stop a page: a test of a listener looks at what it did, or at the log.
