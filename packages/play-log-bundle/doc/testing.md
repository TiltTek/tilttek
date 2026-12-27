# Testing

## The tests of the package

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel or a server: the services on one SQLite database in memory,
the store against the same contract as that of the library in memory, the forms, and each option of the configuration.
In the monorepo, Infection holds it at 100 % of covered mutants, the controllers aside.

The functional suite, under `tests/Functional`, covers the controllers in a small application with the recipes of
`phil/ux-kit-bundle`: each route for a visitor, a stranger, a member who waits, one who declined, one of the group and
who logged the play, the forms without their token or made by hand, and every page in English and in French.

The integration suite, under `tests/Integration`, runs the store from two connections on MySQL and PostgreSQL: set
`TILTTEK_PLAY_LOG_TEST_MYSQL_URL` and `TILTTEK_PLAY_LOG_TEST_POSTGRESQL_URL` to databases it may empty; without them,
it is skipped. MariaDB has no server in this suite: only its collation is tested.

## Testing your services

Use a SQLite database in memory: the schema tool of the ORM makes the three tables. Without the ORM, replace the alias
`Tilttek\PlayLog\Contract\PlayStore` by `Tilttek\PlayLog\Store\InMemoryPlayStore` for a test of `PlayLog` alone; the
pages also need `PlayCatalog`, which `DbalPlayStore` implements.

The first thing to check in an application is its `PlayerAccess`: a visitor gets `null` from `member()`, two accounts
never share an identifier, and `groups()` leaves out a group the member has left.

Then check its `PlayerDirectory`: `companions()` never gives an account that is closed, or that asked not to be found,
and `names()` never gives an e-mail address, nor the name of a member who blocked the viewer or whom the viewer
blocked.

A listener that throws does not stop a page: a test of a listener looks at what it did, or at the log.
