<!-- phil-dev source-sha256=397b5d3ed4c36a7036e3d3f03ce87f2a5852ee70af43052c1f301cf88682ec6f -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekCollectionsBundle` | Le bundle, sa configuration et le module de vie privée |
| `Infrastructure\DependencyInjection\CollectionsServices` | Les services, à partir de la configuration |
| `Infrastructure\DependencyInjection\ConfiguredSalt` | Les sels donnés par une variable d'environnement, vérifiés au premier tirage |
| `Infrastructure\DependencyInjection\DerivedSalt` | Les sels omis, dérivés de `kernel.secret` |
| `Infrastructure\Doctrine\CollectionsTables` | Les six tables |
| `Infrastructure\Doctrine\CollectionsSchemaListener` | Les tables dans le schéma que génère l'ORM |
| `Infrastructure\Doctrine\Rows` | L'insertion idempotente selon la plateforme, et les valeurs d'une ligne |
| `Infrastructure\Exception\IdentifierTaken` | Le refus d'un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé |
| `Infrastructure\Doctrine\DbalCopyStore`, `DbalCompletionStore`, `DbalOpeningStore`, `DbalChoiceStore`, `DbalDailyStore` | Les stockages de la bibliothèque sur DBAL |
| `Infrastructure\Doctrine\DbalCatalog` | Le catalogue dans la base de données |
| `Infrastructure\Almanac\AlmanacDateRule` | Un objet du jour à des dates calculées |
| `Infrastructure\Exchange\CollectionsInventory` | L'inventaire de `tilttek/exchange` |
| `Infrastructure\Dice\CollectionDiceAppearance` | L'apparence des dés de `tilttek/dice-bundle` |
| `Infrastructure\Event\DispatchingObserver`, `CopyGranted` | Les événements |
| `Infrastructure\Projection\SkippingCompletionStore` | Les séries complétées telles que les projections les gardent : saute et journalise celle qui est refusée avec `IdentifierTaken` |
| `Infrastructure\Console\DailyCommand`, `GrantCommand`, `AlbumCommand` | Les commandes |
| `Infrastructure\Twig\CollectionsExtension` | Les fonctions Twig |
| `Infrastructure\Privacy\CollectionsPrivacy` | Le module de `phil/privacy-bundle` |
