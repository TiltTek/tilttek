<!-- phil-dev source-sha256=f6ed75617bfa20ce029ef422dce957a13683fe9ccce56c74d90bc1fc624b9c15 -->
# Points d'extension

| Service ou alias | Ce que c'est |
|---|---|
| `Tilttek\Badges\Badges` (public) | Ce qu'appelle l'application |
| `Tilttek\Badges\Catalog` (public) | Les badges de la configuration ; remplacez-le pour les lire ailleurs |
| `Tilttek\Badges\Store\ProgressStore`, `AwardStore`, `ProfileStore`, `GrantStore` (alias publics) | Les quatre stockages ; faites-en des alias de ceux de l'application |
| `Tilttek\Badges\Contract\ClaimStore` | Défini par l'application qui reçoit des demandes et des nominations : leur export et leur effacement suivent, voir [Vie privée](privacy.md#demandes-et-nominations) |
| `Tilttek\Badges\Contract\Team`, `Holders`, `Wallet` | Définis par l'application pour les badges `draft`, ou qui ont une `limit` ou un `price`, voir [Configuration](configuration.md#badges) |
| `Tilttek\BadgesBundle\Application\Contract\MemberResolver` | Défini par l'application qui active les [codes QR](scan-codes.md) : qui est connecté |
| `Tilttek\Badges\ScanCodes`, `Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk`, `ScanLinks` (publics) | Les codes, le badge que l'un d'eux donne, et son adresse, quand ils sont activés |
| `Tilttek\Badges\Measures` | Défini par l'application quand un critère lit une mesure |
| `Tilttek\Badges\BadgeProjection` (public) | La projection, étiquetée `tilttek_activity.projection` |
| `Tilttek\BadgesBundle\Infrastructure\OpenBadges\BadgeCredentials` (public) | Quand Open Badges est activé et que le composant Uid est installé ; construit sur `Phil\OpenBadges\CredentialIssuer` et `Phil\OpenBadgesBundle\Application\Securing`, qu'enregistre `phil/open-badges-bundle` et qu'une application peut remplacer |

| Événement | Quand |
|---|---|
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded` | L'activité fait gagner un badge, ou un membre en reçoit un par son code QR |
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeRevoked` | Une annulation retire un badge révocable |

Les gabarits `@TilttekBadges/showcase.html.twig`, `@TilttekBadges/overview.html.twig` et
`@TilttekBadges/scan.html.twig` se remplacent comme tout gabarit de bundle, sous `templates/bundles/TilttekBadgesBundle/`.
