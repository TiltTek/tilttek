# Testing

## The tests of the package

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel or a server: the services on one SQLite database in memory, the
store against the same contract as that of the library in memory, the import, the forms, and each option of the configuration.
In the monorepo, Infection holds it at 100 % of covered mutants, the controllers aside.

The functional suite, under `tests/Functional`, covers the controllers in a small application with the recipes of
`phil/ux-kit-bundle`: each shelf for a visitor, a member, a member refused and its owner, the forms without their token or made
by hand, the hostile files, each removal with its confirmation, and every page in English and in French.

The integration suite, under `tests/Integration`, runs the store from two connections on MySQL and PostgreSQL: set
`TILTTEK_GAME_SHELF_TEST_MYSQL_URL` and `TILTTEK_GAME_SHELF_TEST_POSTGRESQL_URL` to databases it may empty; without them, it is
skipped. MariaDB has no server in this suite: only its collation is tested.

## Testing your services

Use a SQLite database in memory: the schema tool of the ORM makes the four tables. Without the ORM, replace the alias
`Tilttek\GameShelf\Contract\ShelfStore` by `Tilttek\GameShelf\Store\InMemoryShelfStore` for a test of `GameShelves` alone; the
page of the sharing, the game nights and the erasure also need `ShelfRegistry`, which `DbalShelfStore` implements.

The first thing to check in an application is its `ShelfAccess`: a visitor gets `null` from `member()`, two accounts never
share an identifier, and `opens()` answers no to a blocked member and for a closed account.

Then check that its `MemberDirectory` never gives an e-mail address nor a full name, since a shelf may be shown to anyone, and
that its listeners read the visibility of a shelf before they tell another member of it.

A listener that throws does not stop a page: a test of a listener looks at what it did, or at the log.
