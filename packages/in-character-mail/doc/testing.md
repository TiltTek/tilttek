# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, sends letters between correspondents and from the game master,
moves the days on, and intercepts, releases, delays and loses letters, with seals and a cipher of the tests. In the
monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that uses the mail

Use `Store\InMemoryMailStore`, give each letter a fixed date, and pass a cipher of your own that enciphers in a way the
test can read.

## The fuzz target

`tests/Fuzz/mail.php` takes from the first byte of its input how many days a letter takes, then an action from each
group of three bytes after it: results or the library's own exception, never another error. The day never goes back, a
recipient reads only a letter that reached them, never one held or lost, a text in cipher until they solve it, a writer
never learns that their letter was held or lost, and only a letter that reached a character of the game master awaits
its answer. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
