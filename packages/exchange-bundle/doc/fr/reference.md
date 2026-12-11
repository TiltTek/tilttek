<!-- phil-dev source-sha256=b6111e723a3bbbee5488e2d3a9880373c6f2da887839786e886f27e4f2c946f4 -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekExchangeBundle` | Le bundle, sa configuration et le module de vie privée |
| `Application\Contract\PointsHold` | Les points d'une récompense réservée retenus, gardés ou rendus |
| `Infrastructure\Points\LedgerPointsHold` | La retenue comme une retenue du grand livre de `Points`, capturée ou libérée |
| `Infrastructure\DependencyInjection\ExchangeServices` | Les services, vérifiés à la compilation du conteneur |
| `Infrastructure\Doctrine\ExchangeTables` | Les sept tables |
| `Infrastructure\Doctrine\ExchangeSchemaListener` | Les tables dans le schéma que génère l'ORM |
| `Infrastructure\Doctrine\Rows` | L'insertion idempotente par plateforme ; les colonnes relues |
| `Infrastructure\Doctrine\DbalCatalog` | Le catalogue dans sa table |
| `Infrastructure\Doctrine\DbalReservationStore` | Les réservations, sous la ligne de verrou de la récompense |
| `Infrastructure\Doctrine\DbalTransferLog` | Le journal des transferts |
| `Infrastructure\Doctrine\DbalOfferStore` | Les offres, leurs objets et leurs réservations d'objets |
| `Infrastructure\Doctrine\DbalTransaction` | Les étapes d'un échange, d'un transfert ou d'un remboursement dans une seule transaction |
| `Infrastructure\DependencyInjection\OneConnectionPass` | Refuse un registre ou un inventaire gardé à part de la connexion des échanges |
| `Infrastructure\Event\DispatchingAnnouncer` | Les événements vers le répartiteur d'événements |
| `Infrastructure\Form\RedeemRewardType`, `TransferPointsType`, `OfferType` | Les formulaires |
| `Infrastructure\Console\ExpireCommand`, `TransfersCommand` | Les commandes |
| `Infrastructure\Privacy\ExchangePrivacy` | L'exportation et l'effacement pour `phil/privacy-bundle` |
