<!-- phil-dev source-sha256=1eb0958e178fc8d71b0149d039cca4df60cf8d7c3dff20d61984654c150900d8 -->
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
| `Infrastructure\Doctrine\DbalCopyStore`, `DbalCompletionStore`, `DbalOpeningStore`, `DbalChoiceStore`, `DbalDailyStore` | Les stockages de la bibliothèque sur DBAL |
| `Infrastructure\Doctrine\DbalCatalog` | Le catalogue dans la base de données |
| `Infrastructure\Almanac\AlmanacDateRule` | Un objet du jour à des dates calculées |
| `Infrastructure\Exchange\CollectionsInventory` | L'inventaire de `tilttek/exchange` |
| `Infrastructure\Dice\CollectionDiceAppearance` | L'apparence des dés de `tilttek/dice-bundle` |
| `Infrastructure\Event\DispatchingObserver`, `CopyGranted` | Les événements |
| `Infrastructure\Console\DailyCommand`, `GrantCommand`, `AlbumCommand` | Les commandes |
| `Infrastructure\Twig\CollectionsExtension` | Les fonctions Twig |
| `Infrastructure\Privacy\CollectionsPrivacy` | Le module de `phil/privacy-bundle` |
