# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, plays a small campaign whose envelopes open one another, fixes the
sheet and the export the game master and the players read, brings a campaign back from its export and falsifies that
file line by line. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that reads a legacy campaign

Use `Store\InMemoryLegacyCampaignStore`, and give each change an `Occasion` with a fixed date.

## The fuzz targets

`tests/Fuzz/campaign.php` takes the elements in play from the first byte of its input, then an envelope, a week or a
change from each group of three bytes after it: changes or the library's own exception, never another error. The
journal is numbered from 1 without gaps and dated in order, nothing destroyed comes back, no envelope whose condition is
met stays sealed after a change, the players' sheet shows no element the table never saw and nothing inside a sealed
envelope, and the export of the game master, restored elsewhere, gives the same campaign.

`tests/Fuzz/export.php` reads its input as the JSON of an export: a campaign or the library's own exception, never
another error, and a campaign read is exported again as the same one.

`composer fuzz` runs both from the corpus under `tests/Fuzz/corpus`.
