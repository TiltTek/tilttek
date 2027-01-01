<!-- phil-dev source-sha256=e5b72d1280228d6c52812f903b97d82bb66c3ca8211bf0880fbebc3b87665dfd -->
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
| `Application\Contract\MemberResolver` | Qui lit un code : écrit par l'application |
| `Infrastructure\Http\ScanController` | La page où mène le code QR d'un badge |
| `Infrastructure\Scan\ScanDesk` | Donne le badge d'un code, ou garde le code dans la session d'un visiteur jusqu'à ce qu'il ait un compte |
| `Infrastructure\Scan\ClaimOnSignIn` | Donne le badge gardé quand il se connecte |
| `Infrastructure\Scan\ScanAttempts` | Compte les codes qui ne donnent rien |
| `Infrastructure\Scan\ScanLinks`, `Infrastructure\Console\ScanUrlCommand` | L'adresse à mettre dans le code QR |
| `Infrastructure\OpenBadges\BadgeCredentials` | Délivre le badge d'un membre comme une attestation |
| `Infrastructure\Privacy\BadgesPrivacy` | Le module de `phil/privacy-bundle` |
