<!-- phil-dev source-sha256=f280edab961f3f9c19603f0e71f769650b1f2eeedeef216c9acb0c598500d5f6 -->
# Points d'extension

| Service ou alias | Ce que c'est |
|---|---|
| `Tilttek\Badges\Badges` (public) | Ce qu'appelle l'application |
| `Tilttek\Badges\Catalog` (public) | Les badges de la configuration ; remplacez-le pour les lire ailleurs |
| `Tilttek\Badges\Store\ProgressStore`, `AwardStore`, `ProfileStore`, `GrantStore` (alias publics) | Les quatre stockages ; faites-en des alias de ceux de l'application |
| `Tilttek\Badges\Contract\ClaimStore` | Défini par l'application qui reçoit des demandes et des nominations : leur export et leur effacement suivent, voir [Vie privée](privacy.md#demandes-et-nominations) |
| `Tilttek\Badges\Contract\Team`, `Holders`, `Wallet` | Définis par l'application pour les badges `draft`, ou qui ont une `limit` ou un `price`, voir [Configuration](configuration.md#badges) |
| `Tilttek\Badges\Measures` | Défini par l'application quand un critère lit une mesure |
| `Tilttek\Badges\BadgeProjection` (public) | La projection, étiquetée `tilttek_activity.projection` |
| `Tilttek\BadgesBundle\Infrastructure\OpenBadges\BadgeCredentials` (public) | Quand Open Badges est activé et que le composant Uid est installé ; construit sur `Phil\OpenBadges\CredentialIssuer` et `Phil\OpenBadgesBundle\Application\Securing`, qu'enregistre `phil/open-badges-bundle` et qu'une application peut remplacer |

| Événement | Quand |
|---|---|
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded` | L'activité fait gagner un badge |
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeRevoked` | Une annulation retire un badge révocable |

Les gabarits `@TilttekBadges/showcase.html.twig` et `@TilttekBadges/overview.html.twig` se remplacent comme tout
gabarit de bundle, sous `templates/bundles/TilttekBadgesBundle/`.
