# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, moves models forward and back, reads the progress and the history
of a month, and checks what the owner and another member may see and do. In the monorepo, Infection holds the package
at 100 % of covered mutants.

## Testing code that uses the collection

Use `Store\InMemoryMinisStore`, and give each move and each photo a fixed date.

## The fuzz target

`tests/Fuzz/collection.php` takes an action from each group of three bytes of its input — add, move, link, share, add
or remove a photo, remove a miniature — as the owner or another member: results or the library's own exception, never
another error. A refused change writes nothing, nobody changes a miniature that is not theirs, a miniature always counts
as many models as it holds, another member sees only what is shared, and the history adds up to where the models stand.
`composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
