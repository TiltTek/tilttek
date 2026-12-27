# Reference

| Class | Role |
|---|---|
| `TilttekCollectionsBundle` | The bundle, its configuration and the privacy module |
| `Infrastructure\DependencyInjection\CollectionsServices` | The services, from the configuration |
| `Infrastructure\DependencyInjection\ConfiguredSalt` | The salts given by an environment variable, checked at the first draw |
| `Infrastructure\DependencyInjection\DerivedSalt` | The salts left out, derived from `kernel.secret` |
| `Infrastructure\Doctrine\CollectionsTables` | The six tables |
| `Infrastructure\Doctrine\CollectionsSchemaListener` | The tables in the schema the ORM generates |
| `Infrastructure\Doctrine\Rows` | The idempotent insertion per platform, and the values of a row |
| `Infrastructure\Exception\IdentifierTaken` | The refusal of an identifier that differs by final spaces only from one already kept |
| `Infrastructure\Doctrine\DbalCopyStore`, `DbalCompletionStore`, `DbalOpeningStore`, `DbalChoiceStore`, `DbalDailyStore` | The library's stores on DBAL |
| `Infrastructure\Doctrine\DbalCatalog` | The catalog in the database |
| `Infrastructure\Almanac\AlmanacDateRule` | An item of the day on computed dates |
| `Infrastructure\Exchange\CollectionsInventory` | The inventory of `tilttek/exchange` |
| `Infrastructure\Dice\CollectionDiceAppearance` | The dice appearance of `tilttek/dice-bundle` |
| `Infrastructure\Event\DispatchingObserver`, `CopyGranted` | The events |
| `Infrastructure\Projection\SkippingCompletionStore` | The sets completed as the projections keep them: skips and logs one refused with `IdentifierTaken` |
| `Infrastructure\Console\DailyCommand`, `GrantCommand`, `AlbumCommand` | The commands |
| `Infrastructure\Twig\CollectionsExtension` | The Twig functions |
| `Infrastructure\Privacy\CollectionsPrivacy` | The module of `phil/privacy-bundle` |
