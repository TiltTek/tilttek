# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the campaign | Implement `Contract\LegacyCampaignStoreInterface`; the service checks every rule before it writes. The store refuses an identifier already taken, `append()` a batch that does not follow the last change kept, and `restore()` a campaign that has begun; these last two keep everything or nothing. It tells identifiers apart by case, and takes the additions to one campaign in turn: past a bound, an export is never read back. `Condition::fromArray()` reads a stored condition back. |
| Name the kinds and the stickers | Choose your slugs, and translate each in the application. |
| Choose who reads a page | Pass `Perspective::GameMaster` or `Perspective::Players` to `sheet()`, `journal()` or `export()`. |
| React to an opening | Read the changes `unlock()`, `destroy()`, `mark()`, `open()` and `startNextWeek()` return: an `EnvelopeOpened` among them is the moment to show its content. |
| Keep a copy elsewhere | Store the JSON of `export()`; its `format` says which shape it has. `CampaignExport::read()` and `restore()` bring back the one of the game master. |
