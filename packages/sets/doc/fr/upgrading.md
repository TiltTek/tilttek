<!-- phil-dev source-sha256=05654a94ff7c36ebba2334b431850d2ba3bad5cd5b123f7a1273b4406ee75814 -->
<!-- phil-dev source-sha256=0 -->
# Mise à niveau

## De la 0.3 à la 0.4

`UtcClock` est retirée. Une application qui la nommait donne à la place le `Clock` de symfony/clock, qui donne la même
heure :

```php
use Symfony\Component\Clock\Clock;

$clock = new Clock(timezone: new DateTimeZone('UTC'));
```

Une application qui ne donne aucune horloge à `Sets` n'a rien à faire : `Sets` lit déjà celle-là.
