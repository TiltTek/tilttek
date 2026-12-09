# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network, on a contest of the tests whose
beginners take two entries, whose masters have three minutes on stage and whose groups have four. The tests take each
bound at its last allowed value and at the first refused one, pin the order drawn from a seed, follow the waitlist
through withdrawals, score through a `ReviewBoard` of phil/proposal-review in memory, and read each refusal of the
stored forms from the start of its message. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that uses a contest

Build a `Contest`, register a few entries at an instant inside its window, then draw a `RunningOrder`; count `Vote`
values with a `PublicVote`, and build `Standing` values of phil/proposal-review to try `Awards::decide()`.

## The fuzz target

`tests/Fuzz/registrations.php` reads the stored form of registrations from any JSON text: registrations or
`InvalidCosplayContest`, never another error. Registrations written back read back to the same form; the order drawn
from them keeps each division in one block and starts each entry after the one before has left the stage, and reads
back from its own form; one vote for each entry ties them all; the awards are decided. `composer fuzz` runs it from the
corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/CosplayContestBench.php` measures, on a contest of 5 000 entries in 20 divisions: the stored form
read back, one more entry registered, the order drawn with its slots, the awards, and the count of 20 000 votes on a
ballot of 100 entries. `composer bench` runs it.
