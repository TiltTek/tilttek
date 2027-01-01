# Extension points

| Service or alias | What it is |
|---|---|
| `Tilttek\Badges\Badges` (public) | What the application calls |
| `Tilttek\Badges\Catalog` (public) | The badges from the configuration; replace it to read them elsewhere |
| `Tilttek\Badges\Store\ProgressStore`, `AwardStore`, `ProfileStore`, `GrantStore` (public aliases) | The four stores; alias them to the application's own |
| `Tilttek\Badges\Contract\ClaimStore` | Defined by the application that takes requests and nominations: their export and erasure follow, see [Privacy](privacy.md#requests-and-nominations) |
| `Tilttek\Badges\Contract\Team`, `Holders`, `Wallet` | Defined by the application for the badges that are a `draft`, or have a `limit` or a `price`, see [Configuration](configuration.md#badges) |
| `Tilttek\BadgesBundle\Application\Contract\MemberResolver` | Defined by the application that enables the [scan codes](scan-codes.md): who is signed in |
| `Tilttek\Badges\ScanCodes`, `Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk`, `ScanLinks` (public) | The codes, the badge given by one, and its address, when the scan codes are enabled |
| `Tilttek\Badges\Measures` | Defined by the application when a criterion reads a measure |
| `Tilttek\Badges\BadgeProjection` (public) | The projection, tagged `tilttek_activity.projection` |
| `Tilttek\BadgesBundle\Infrastructure\OpenBadges\BadgeCredentials` (public) | When Open Badges are enabled and the Uid component installed; built on `Phil\OpenBadges\CredentialIssuer` and `Phil\OpenBadgesBundle\Application\Securing`, which `phil/open-badges-bundle` registers and an application may replace |

| Event | When |
|---|---|
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded` | The activity earns a badge, or a member receives one by its QR code |
| `Tilttek\BadgesBundle\Infrastructure\Event\BadgeRevoked` | A cancellation withdraws a revocable badge |

The templates `@TilttekBadges/showcase.html.twig`, `@TilttekBadges/overview.html.twig` and
`@TilttekBadges/scan.html.twig` are overridden like any bundle template, under `templates/bundles/TilttekBadgesBundle/`.
