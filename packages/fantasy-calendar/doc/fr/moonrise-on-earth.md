<!-- phil-dev source-sha256=040f124cbdfede732bbd3a46234cef783bd818feed1336fa9dfed7299d26090b -->
# Lever de lune sur Terre

Une `Moon` d'un monde imaginaire a des phases, au jour près. Une campagne sur Terre peut avoir besoin de l'heure où se
lève la vraie lune : la porte d'une ruine s'ouvre au premier lever de lune après l'arrivée du groupe.
`Earth\MoonHorizon` la donne pour un lieu :

```php
use Tilttek\FantasyCalendar\Earth\MoonHorizon;
use Tilttek\FantasyCalendar\Earth\MoonPresence;
use Tilttek\FantasyCalendar\Earth\Place;

$moon = new MoonHorizon(new Place(latitude: 78.22, longitude: 15.65));      // Longyearbyen
$arrival = new DateTimeImmutable('2026-12-22 12:00', new DateTimeZone('Arctic/Longyearbyen'));

$moon->isUp($arrival);                                    // true
$moon->day($arrival)->presence;                           // MoonPresence::AlwaysUp
$moon->nextRise($arrival);                                // 2026-12-28 20:37, six days later
```

- `nextRise($after)` est le premier lever après le moment, qu'il vienne le soir même, après minuit ou, près des pôles,
  des semaines plus tard ; minuit ne change rien. Une lune déjà levée doit d'abord se coucher : quand la scène doit
  alors commencer tout de suite, demandez `isUp()` avant.
- `isUp($moment)` dit si la lune est au-dessus de l'horizon.
- `day($moment)` donne le jour civil du moment, de minuit à minuit, pour une page qui montre la journée : son premier
  lever, `rise`, son premier coucher, `set`, et sa `presence`.

| `MoonPresence` | Le jour |
|---|---|
| `CrossesHorizon` | La lune se lève, se couche ou fait les deux. |
| `AlwaysUp` | Au-dessus de l'horizon toute la journée : affichez « déjà au-dessus de l'horizon » plutôt qu'une heure vide. |
| `AlwaysDown` | Au-dessous de l'horizon toute la journée. |

La lune se lève environ cinquante minutes plus tard chaque jour : à peu près une fois par mois, un jour a un coucher
sans lever, ou un lever sans coucher, et l'un des deux est null même loin des pôles. Les jours qui ont les deux, le
coucher peut venir avant le lever.

Chaque moment rendu est dans le fuseau horaire du moment demandé. Un jour est celui de ce fuseau, long de 23 ou de 25
heures quand les horloges changent.

## Ce que cela vaut

La lune est placée par les formules de basse précision de l'*Astronomical Almanac*, sans fichier ni réseau. Un lever est
juste à quelques minutes près aux latitudes moyennes, et à davantage près des pôles, où la lune frôle l'horizon ; il
sert à une histoire, pas à la navigation. L'horizon est plat et au niveau de la mer, avec la réfraction habituelle de
l'air : une montagne, une forêt ou des nuages sont au meneur de jeu de les raconter.

Les années vont de 1000 à 2999, dans le calendrier grégorien et en temps universel ; une autre année est refusée avec
`OutOfRange`, comme un lieu hors de la Terre. La précision baisse loin du présent, puisque la rotation de la Terre
ralentit de façon irrégulière : vers l'an 1000, comptez une demi-heure.
