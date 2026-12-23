<!-- phil-dev source-sha256=747cc3ddc449f99124ba287a21e5c7ecd41be79158f4f93796da4b2cc7f1e826 -->
# Neige et vent

Deux calculs sur des relevés que garde l'application — saisis à la main, ou tirés de sa propre météo —, à part des
prévisions. Ils ne tirent rien au hasard et ne gardent rien.

## La neige entre deux refuges

Un groupe campe entre le refuge du lac, à 2 km avec 10 cm de neige, et celui du col, à 4 km avec 40 cm :

```php
use Tilttek\Weather\Snow\SnowEstimate;
use Tilttek\Weather\Snow\SnowReading;

$snow = SnowEstimate::between([
    new SnowReading('lake', depth: 10, distance: 2),
    new SnowReading('pass', depth: 40, distance: 4),
]);

$snow->depth;         // 20.0
$snow->isMeasured();  // false
```

Chaque relevé compte en proportion inverse de sa distance : le lac, deux fois plus proche, compte deux fois plus. Le
second argument est l'exposant de la distance, 1 par défaut, jusqu'à 10 : avec 2, le lac compte quatre fois plus, et
l'estimation est de 16 cm. L'estimation reste toujours entre le relevé le plus bas et le plus haut ; elle ne sait rien
du relief qui les sépare.

Sur un refuge — une distance de 0 —, la profondeur est celle de son relevé, quoi que disent les autres, et `measuredAt`
nomme le lieu, pour qu'une page montre un relevé comme un relevé et une estimation comme une estimation. Deux relevés du
même endroit qui se contredisent sont refusés plutôt que moyennés : l'application choisit, le plus récent par exemple.

Les profondeurs sont en centimètres, de 0 à 10 000. Les distances sont dans l'unité de la carte — kilomètres,
hexagones, jours de marche —, la même pour chaque relevé, et l'application les mesure. Une estimation prend de 1 à 1000
relevés.

## Le vent dominant

Une direction est un angle sur un cercle : la moyenne simple de 350° et de 10° est 180°, le sud, alors que le vent est
venu du nord toute la journée. `PrevailingWind` additionne plutôt les vents comme des flèches, chacune aussi longue que
son quart de veille :

```php
use Tilttek\Weather\Wind\PrevailingWind;
use Tilttek\Weather\Wind\WindReading;

$day = PrevailingWind::of([
    new WindReading(from: 350, duration: 4),
    new WindReading(from: 10, duration: 4),
]);

$day->from;         // 0.0
$day->point();      // CompassPoint::North
$day->steadiness;   // 0.98
```

Une direction est celle d'où vient le vent, en degrés dans le sens horaire à partir du nord, de 0 à 360. La durée est
dans l'unité où compte l'application, au-dessus de 0 ; sans durée, chaque quart compte autant.

`steadiness` va de 0 à 1, le même vent toute la journée. Un vent d'est aussi long qu'un vent d'ouest ne laisse rien :
`from` et `point()` sont null, et la page montre qu'aucune direction n'a dominé, les quarts restant dans `readings`.
Près de 0, une direction existe mais dit peu : une application peut n'en montrer aucune sous une constance
de son choix.

Un résumé prend de 1 à 10 000 relevés. La force du vent n'en fait pas partie.
