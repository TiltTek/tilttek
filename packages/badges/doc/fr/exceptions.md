<!-- phil-dev source-sha256=d9f59da0e4dd5a9f8cfe8eec8287083d85b0413fab9aea6f62a0c715d3439cfe -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Badges\Exception\BadgesException` : attrapez-la pour les
attraper toutes.

| Exception | Étend | Levée quand |
|---|---|---|
| `InvalidBadge` | `InvalidArgumentException` | Un badge, un critère, un palier, un ensemble, un catalogue, une progression, une attribution, un profil, une échelle de rareté ou un nom d'application n'est pas cohérent, un badge archivé attribué à la main, ou un badge détenu omis du catalogue suivant ; le message dit ce qui ne va pas |
| `UnknownBadge` | `OutOfBoundsException` | Un code que le catalogue ne contient pas, ou un brouillon demandé hors de l'équipe : `No badge is named "gold".` |
| `UnknownBadgeSet` | `OutOfBoundsException` | Un code d'ensemble que le catalogue ne déclare pas : `No set of badges is named "season-1".` |
| `NotEarned` | `DomainException` | Un badge que le membre n'a pas gagné est montré, mis en vitrine, porté, partagé ou délivré : `member:44 has not earned the badge "gold".` |
| `AccessDenied` | `RuntimeException` | Une autre application lit les badges d'un membre sans son consentement : `member:44 has not allowed "portfolio" to read their badges.` |
| `AwardConflict` | `RuntimeException` | D'autres attributions faites au même moment ont pris, à chaque tentative, le numéro d'un badge répétable attribué à la main : `The badge "games" could not be awarded by hand to member:44: other awards took its number 5 times in a row.` |

`BadgeSets` laisse passer les exceptions de `tilttek/sets` : `DefinitionConflict` quand un ensemble a changé sans
nouvelle version, `UnknownSet` quand un ensemble n'a jamais été défini.
