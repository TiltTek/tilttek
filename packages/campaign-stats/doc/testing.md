# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, summarizes one small campaign over its whole life and over a
month, counts a session reported twice once, reads each source up to its bound, and keeps a player's luck from anyone
else. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that reads the statistics

Fill a `Store\InMemoryCampaignSource` with the sessions, milestones and rolls of the case, each roll with the moment it
was rolled at, and pass it to `CampaignStatistics`. Give fixed dates: the summary depends on no clock.

## The fuzz target

`tests/Fuzz/summary.php` reads a session or a roll from each group of four bytes of its input: a summary or
`InvalidCampaignStats`, never another error. Each session counts once, held or cancelled; no player comes to more
sessions than were held; the dice add up to the rolls given; the attendance stays in its order; the average length stays
within the bounds of a session. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
