# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, plays scenes freely and in turn, with absences, skipped turns,
whispers, hidden posts and the archive, and rolls the dice of a post with a seeded engine. In the monorepo, Infection
holds the package at 100 % of covered mutants.

## Testing code that runs a game by post

Use `Store\InMemoryPbpStore`, pass `PlayByPost` a `Random\Randomizer` with a seeded engine such as `Mt19937`, and give
each post a fixed date.

## The fuzz target

`tests/Fuzz/pbp.php` takes from the first byte of its input whether the game takes links, then an action from each group
of three bytes after it, seating and unseating players among them: results or the library's own exception, never another
error. Posts are numbered without gaps and dated in order, a post that rolled dice is never edited, a player never reads
a whisper not theirs nor a hidden post, nor a scene once unseated, the scene a player reads counts the posts of their
thread and has the summary as kept, the turn rests with a participant, and a game that takes no link holds none.
`composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
