# Installation

```sh
composer require tilttek/larp-timeline
```

The package needs PHP 8.5 or later with `ext-mbstring`, `tilttek/fantasy-calendar` and `psr/clock`. It holds no
bundle and no state: an application builds its values and its two services itself, or lets its container do it.

## Wiring

```php
use Tilttek\LarpTimeline\TimelineCodec;
use Tilttek\LarpTimeline\TimelineReader;

$codec = new TimelineCodec();
$reader = new TimelineReader($clock);

$timeline = $codec->fromArray($stored, $calendar);
$entries = $reader->seenBy($timeline, $viewer);
```

- `$calendar` is the `Calendar` of `tilttek/fantasy-calendar` the world is dated in; a timeline is read with the
  calendar it was written for, by its identifier.
- `$clock` is a PSR-20 clock: the `MockClock` of `symfony/clock` in tests, the clock of the application otherwise.
- `$stored` is the plain array `toArray()` wrote, kept in a JSON column or a file.
