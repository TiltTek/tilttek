<!-- phil-dev source-sha256=6cfd70101ea21dd4558655c2e6af7ad7be61332c2349812c297148edcaed37b6 -->
# Installation

```sh
composer require tilttek/larp-timeline
```

Le paquet demande PHP 8.5 ou plus récent avec `ext-mbstring`, `tilttek/fantasy-calendar` et `psr/clock`. Il n'a ni
bundle ni état : une application construit elle-même ses valeurs et ses deux services, ou laisse son conteneur le
faire.

## Câblage

```php
use Tilttek\LarpTimeline\TimelineCodec;
use Tilttek\LarpTimeline\TimelineReader;

$codec = new TimelineCodec();
$reader = new TimelineReader($clock);

$timeline = $codec->fromArray($stored, $calendar);
$entries = $reader->seenBy($timeline, $viewer);
```

- `$calendar` est le `Calendar` de `tilttek/fantasy-calendar` où le monde est daté ; une ligne du temps se relit avec
  le calendrier pour lequel elle a été écrite, par son identifiant.
- `$clock` est une horloge PSR-20 : la `MockClock` de `symfony/clock` dans les tests, l'horloge de l'application
  ailleurs.
- `$stored` est le tableau simple qu'a écrit `toArray()`, gardé dans une colonne JSON ou un fichier.
