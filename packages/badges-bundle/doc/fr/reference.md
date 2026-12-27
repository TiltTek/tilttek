<!-- phil-dev source-sha256=bbf897e44c586243e60512b07768951b9797ae7905c5807ce313539c96d1415d -->
# Référence

| Classe | Rôle |
|---|---|
| `TilttekBadgesBundle` | Le bundle et sa configuration `tilttek_badges` |
| `Infrastructure\DependencyInjection\BadgesServices` | Déclare les services à partir de la configuration |
| `Infrastructure\Doctrine\BadgesTables` | Les quatre tables |
| `Infrastructure\Doctrine\BadgesSchemaListener` | Les ajoute au schéma que génère l'ORM |
| `Infrastructure\Doctrine\DbalProgressStore`, `DbalAwardStore`, `DbalProfileStore`, `DbalGrantStore` | Les stockages sur Doctrine DBAL |
| `Infrastructure\Doctrine\Rows` | L'insertion idempotente selon la plateforme et la lecture des valeurs des lignes |
| `Infrastructure\Exception\IdentifierTaken` | Le refus d'un identifiant qui ne diffère que par des espaces finales d'un autre déjà gardé |
| `Infrastructure\Event\BadgeAwarded`, `BadgeRevoked` | Les événements |
| `Infrastructure\Event\DispatchingObserver` | Change en événements ce qu'annonce la projection |
| `Infrastructure\Projection\SkippingAwardStore` | Les attributions telles que la projection les garde : saute et journalise celle qui est refusée avec `IdentifierTaken` |
| `Infrastructure\Twig\BadgesExtension` | Les fonctions Twig |
| `Infrastructure\Console\AwardCommand`, `RevokeCommand`, `ListCommand` | Les commandes |
| `Infrastructure\OpenBadges\BadgeCredentials` | Délivre le badge d'un membre comme une attestation |
| `Infrastructure\Privacy\BadgesPrivacy` | Le module de `phil/privacy-bundle` |
