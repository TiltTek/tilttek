<!-- phil-dev source-sha256=7489c43aef8d3d6d6ad55c2e0ea8a922033ec382bb20151988dbdc3862841802 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Badges\Exception\BadgesException` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidBadge` | `InvalidArgumentException` | Un badge, un critère, un palier, un ensemble, un catalogue, une progression, une attribution, un profil, une échelle de rareté ou un nom d'application n'est pas cohérent, un badge archivé attribué à la main, un badge détenu omis du catalogue suivant, ou un code à lire sans ses dates ou avec une clé trop courte ; le message dit ce qui ne va pas |
| `UnknownBadge` | `OutOfBoundsException` | Un code que le catalogue ne contient pas, ou un brouillon demandé hors de l'équipe : `No badge is named "gold".` |
| `UnknownBadgeSet` | `OutOfBoundsException` | Un code d'ensemble que le catalogue ne déclare pas : `No set of badges is named "season-1".` |
| `NotEarned` | `DomainException` | Un badge que le membre n'a pas gagné est montré, mis en vitrine, porté, partagé ou délivré : `member:44 has not earned the badge "gold".` ; ou il manque au membre les points contre lesquels un badge s'ouvre |
| `AccessDenied` | `RuntimeException` | Une autre application lit les badges d'un membre sans son consentement : `member:44 has not allowed "portfolio" to read their badges.` ; des membres qui ne sont pas amis comparent leurs badges ; le catalogue public est fermé |
| `LimitReached` | `RuntimeException` | Un badge réservé à ses premiers membres est allé à autant de membres que sa limite : `The badge "founder" went to its first 100 members: no one else earns it.` |
| `ClaimRefused` | `RuntimeException` | Une demande ou une nomination que la file ne prend pas, ou une décision prise par le candidat ou par l'auteur de la nomination ; le message dit quelle règle |
| `UnknownClaim` | `OutOfBoundsException` | Un identifiant de demande que la file ne connaît pas : `There is no claim "4f1c".` |
| `AwardConflict` | `RuntimeException` | D'autres attributions faites au même moment ont pris, à chaque tentative, le numéro d'un badge répétable attribué à la main : `The badge "games" could not be awarded by hand to member:44: other awards took its number 5 times in a row.` |

`BadgeSets` laisse passer les exceptions de `tilttek/sets` : `DefinitionConflict` quand un ensemble a changé sans
nouvelle version, `UnknownSet` quand un ensemble n'a jamais été défini.
