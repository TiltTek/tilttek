# Upgrading

## From 0.3 to 0.4

`UtcClock` is removed. An application that named it gives symfony/clock's `Clock` instead, which tells the same time:

```php
use Symfony\Component\Clock\Clock;

$clock = new Clock(timezone: new DateTimeZone('UTC'));
```

An application that gives `Sets` no clock has nothing to do: `Sets` already reads that one.
