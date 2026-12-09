<!-- phil-dev source-sha256=b836df28e185f0cd85218982a6ba833460176f5d73f5a7f8ddaf1bf20813728a -->
# L'ordre de passage

## Le tirer

```php
use Tilttek\CosplayContest\RunningOrder;

$order = RunningOrder::draw($registrations, 'spring-2027', breakSeconds: 300);
$order = RunningOrder::draw($registrations, 'spring-2027', ['group', 'master']); // the beginners go on another day
```

- Seules les inscrites passent sur scène, division par division, chaque division d'un seul bloc ; les divisions
  viennent dans l'ordre donné, celui du concours par défaut, et une division laissée de côté passe une autre fois.
- Dans une division, les inscriptions passent dans l'ordre du hachage SHA-256 de la graine, d'un octet NUL et de
  l'identifiant de l'inscription, en hexadécimal. La même graine et les mêmes inscriptions donnent toujours le même
  ordre : les organisateurs peuvent publier la graine, et chacun peut tirer l'ordre de nouveau.
- La graine est une ligne de 1 à 200 caractères ; la pause entre deux divisions dure 0 à 3 600 secondes.

## Les passages

```php
foreach ($order->slots() as $slot) {
    // $slot->position (from 1), $slot->entry, $slot->startsAt and $slot->endsAt(), in seconds from the start of the show
}

$order->slotOf('e-17');
$order->seconds();   // from the first entry on stage to the last one off
$order->ids();       // the identifiers, in order
```

Chaque inscription a les secondes qu'elle a demandées sur scène. Le changement de scène du concours sépare deux
inscriptions ; entre deux divisions, la pause s'y ajoute.

## Le changer

```php
$order = $order->moveTo('e-17', 3);   // within the block of its division
$order = $order->scratch('e-22');     // an entry that does not show up
```

L'ordre est immuable : les deux en donnent un nouveau. `moveTo()` refuse une position hors du bloc de la division de
l'inscription ; les inscriptions qui suivent une inscription retirée montent et commencent plus tôt.
`RunningOrder::of()` reconstruit un ordre à partir de ses identifiants, comme une forme stockée le garde, et refuse
une inscription qui n'est pas inscrite, nommée deux fois, ou une division coupée en deux blocs.
