# Reference

| Class | Role |
|---|---|
| `TilttekBadgesBundle` | The bundle and its configuration `tilttek_badges` |
| `Infrastructure\DependencyInjection\BadgesServices` | Declares the services from the configuration |
| `Infrastructure\Doctrine\BadgesTables` | The four tables |
| `Infrastructure\Doctrine\BadgesSchemaListener` | Adds them to the schema the ORM generates |
| `Infrastructure\Doctrine\DbalProgressStore`, `DbalAwardStore`, `DbalProfileStore`, `DbalGrantStore` | The stores on Doctrine DBAL |
| `Infrastructure\Doctrine\Rows` | The idempotent insertion per platform and the reading of row values |
| `Infrastructure\Exception\IdentifierTaken` | The refusal of an identifier that differs by final spaces only from one already kept |
| `Infrastructure\Event\BadgeAwarded`, `BadgeRevoked` | The events |
| `Infrastructure\Event\DispatchingObserver` | Turns what the projection tells into events |
| `Infrastructure\Projection\SkippingAwardStore` | The awards as the projection keeps them: skips and logs one refused with `IdentifierTaken` |
| `Infrastructure\Twig\BadgesExtension` | The Twig functions |
| `Infrastructure\Console\AwardCommand`, `RevokeCommand`, `ListCommand` | The commands |
| `Application\Contract\MemberResolver` | Who scans a code: written by the application |
| `Infrastructure\Http\ScanController` | The page a badge's QR code leads to |
| `Infrastructure\Scan\ScanDesk` | Gives the badge of a code, or keeps the code in a visitor's session until they have an account |
| `Infrastructure\Scan\ClaimOnSignIn` | Gives the badge kept when they sign in |
| `Infrastructure\Scan\ScanAttempts` | Counts the codes that give nothing |
| `Infrastructure\Scan\ScanLinks`, `Infrastructure\Console\ScanUrlCommand` | The address to put in the QR code |
| `Infrastructure\OpenBadges\BadgeCredentials` | Issues a member's badge as a credential |
| `Infrastructure\Privacy\BadgesPrivacy` | The module of `phil/privacy-bundle` |
