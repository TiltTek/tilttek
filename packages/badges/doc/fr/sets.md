<!-- phil-dev source-sha256=15182fec408c59b4256a4b505bcfe15af553fc59f7cb029fd4aa47f7be617426 -->
# Ensembles de badges

Un ensemble réunit des badges à compléter : ceux du site, ceux d'une saison, ceux d'une convention. Sa complétion est
gardée par `tilttek/sets`, la brique neutre que les collections et les planches d'autocollants utilisent aussi : une
complétion est consignée une fois, avec la version de l'ensemble sous laquelle elle a été obtenue, et elle reste.

## Déclarer un ensemble

Un badge nomme son ensemble ; le catalogue déclare l'ensemble, avec sa version, s'il est additionnel, et les paliers et
récompenses de `tilttek/sets`.

```php
use Tilttek\Badges\{Badge, BadgeSet, Catalog};
use Tilttek\Sets\{Reward, Tier};

$catalog = new Catalog([
    new Badge('first-game', 'badges.first_game', $criterion, set: 'season-1'),
    new Badge('ten-games', 'badges.ten_games', $other, set: 'season-1'),
    new Badge('booth', 'badges.booth', $manual, set: 'convention-2026'),
], [
    new BadgeSet('season-1', version: 1, tiers: [new Tier('half', required: 1)], rewards: [new Reward('points', 'xp', 50)]),
    new BadgeSet('convention-2026', additional: true),
]);
```

À partir de valeurs simples, les ensembles viennent en troisième :

```php
$catalog = Catalog::fromArray([
    'first-game' => ['set' => 'season-1', 'criterion' => ['first' => ['verbs' => ['game.played']]]],
    'booth' => ['set' => 'convention-2026', 'criterion' => ['manual' => true]],
], 'America/Toronto', [
    'season-1' => ['version' => 1, 'tiers' => [['code' => 'half', 'required' => 1]], 'rewards' => [['kind' => 'points', 'reference' => 'xp', 'quantity' => 50]]],
    'convention-2026' => ['additional' => true],
]);
```

Un badge qui nomme un ensemble que le catalogue ne déclare pas est refusé, comme un ensemble dont les paliers ne sont
pas cohérents. `Catalog::sets()`, `set()`, `inSet()` et `definition()` les relisent.

## Ce qu'exige un ensemble

La définition d'un ensemble contient ses badges publiés, dans l'ordre du catalogue : un badge archivé n'est plus exigé,
un brouillon ne l'est pas encore. Un ensemble sans badge publié n'a pas de définition.

Tout changement de ces badges — un badge ajouté, archivé ou publié — change l'ensemble et prend une nouvelle version.
Une version, une fois définie, n'est jamais réécrite : `BadgeSets::define()` lève
`Tilttek\Sets\Exception\DefinitionConflict` quand un ensemble a changé sous la même version. Un membre qui a complété
une version antérieure garde sa complétion ; la progression le dit, pour que le site l'invite à compléter les nouveaux
badges.

## Définir et consigner

```php
use Tilttek\Badges\{BadgeSets, SetRecorder};
use Tilttek\Sets\Sets;

$badgeSets = new BadgeSets($catalog, new Sets($definitions, $completions, $clock, $dispatcher), $awards);
$badgeSets->define();                                  // une fois le catalogue changé, au déploiement

$projection = new BadgeProjection($evaluator, $progress, $awards, new SetRecorder($badgeSets, $observer));
```

`SetRecorder` est un `AwardObserver` : chaque fois que la projection attribue un badge publié d'un ensemble, il avertit
l'observateur qu'il enveloppe, puis consigne l'ensemble. La complétion et les paliers atteints sont annoncés par les
événements de `tilttek/sets`, `SetCompleted` et `TierReached`, avec les récompenses déclarées ; l'application les
accorde dans des gestionnaires idempotents. Une attribution à la main n'est annoncée à aucun observateur : appeler
`BadgeSets::record()` après elle.

| Méthode | Retourne |
|---|---|
| `define()` | Combien de versions étaient nouvelles |
| `progress($member, $set)` | Où en est le membre dans l'ensemble, sans rien consigner |
| `record($member, $set)` | La même chose, avec la complétion et les paliers atteints pour la première fois consignés |
| `overview($member)` | La progression dans chaque ensemble qui contient un badge publié, par code ; un ensemble dont tous les badges sont cachés et non obtenus est omis |
| `completed($member)` | Si le membre a complété, une fois, chaque ensemble qui n'est pas additionnel |

## Badges cachés

Une progression peut être envoyée telle quelle au membre qu'elle concerne : elle ne contient jamais le code d'un badge
caché qu'il n'a pas obtenu. `SECRET-1`, `SECRET-2`… tiennent la place de ces badges dans `$evaluation->missing` et dans
les membres de `$evaluation->set`, pour que le compte, le pourcentage et les paliers restent ceux de l'ensemble.
`BadgeSets::isSecret()` les reconnaît : aucun badge du catalogue n'a un tel code, alors écartez-les avant d'en chercher
un.

```php
$toEarn = array_filter($progress->evaluation->missing, static fn (string $code): bool => !BadgeSets::isSecret($code));
```

## Ensembles additionnels

Un ensemble additionnel — un nouveau contenu, un événement, une convention — se complète seul et ne compte pas dans la
complétion du catalogue : `completed()` l'omet. Un catalogue sans autre ensemble n'est jamais complété.
