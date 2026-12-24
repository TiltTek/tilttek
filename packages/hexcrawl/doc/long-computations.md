# Long computations

The bounds of `Limits` keep every computation within 64-bit integers. They do not keep it short enough for a web
request: at the bounds, some take several seconds.

## What takes long

Measured on PHP 8.5, on a development machine; the same machine, busy, took up to twice as long.

| Computation | At the bounds | Time |
|---|---|---|
| `Trace::simplified()` | 10 000 hexagons in a zigzag that narrows, the worst case | 17.9 s |
| `Spacing::sites()` | Every hexagon of a map of 512 × 512 as candidates | 5.1 s |
| `ReliefGenerator::generate()` | 512 × 512 hexagons, eight octaves | 4.6 s |
| `Islands::of()` | The islands of such a map | 4 to 8 s |
| `EncounterZones::from()` | 60 tracks close together | 1.9 s |
| `Border::crossings()` | 1 000 stones | 1.3 s |

`Trace::simplified()` is quadratic in the worst case, when each cut falls next to an end of its section: ten times the
hexagons take about a hundred times as long. 1 000 hexagons in the same zigzag take about a third of a second.
`simplifiedHexes()` runs the same computation.

## A long trace in the background

Simplify a long trace outside the request, and show the whole trace until the simplified one is ready. With Symfony
Messenger, which the application installs since this package does not require it, the message carries the identifier of
the trace, not its hexagons:

```php
// src/Message/SimplifyTrace.php
namespace App\Message;

final readonly class SimplifyTrace
{
    /** @param list<int> $waypoints */
    public function __construct(
        public string $traceId,
        public int $toleranceTenths,
        public array $waypoints = [],
    ) {
    }
}
```

```php
// src/MessageHandler/SimplifyTraceHandler.php
namespace App\MessageHandler;

use App\Map\TraceStore;
use App\Message\SimplifyTrace;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Tilttek\Hexcrawl\Exception\InvalidMap;

#[AsMessageHandler]
final readonly class SimplifyTraceHandler
{
    public function __construct(private TraceStore $traces)
    {
    }

    public function __invoke(SimplifyTrace $message): void
    {
        $trace = $this->traces->get($message->traceId);

        try {
            $kept = $trace->simplified($message->toleranceTenths, $message->waypoints);
        } catch (InvalidMap $refused) {
            throw new UnrecoverableMessageHandlingException($refused->getMessage(), previous: $refused);
        }

        $this->traces->saveSimplified($message->traceId, $kept);
    }
}
```

`TraceStore` is yours: it keeps the traces and their simplified indexes. A tolerance or a waypoint out of bounds stays
so: `UnrecoverableMessageHandlingException` tells Messenger not to try again.

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            App\Message\SimplifyTrace: async
```

`bin/console messenger:consume async` runs the worker. The other computations of the table move to the background the
same way.

## Traces that members send

10 000 hexagons is the bound of the library, not one for a public form: a few such traces keep every worker busy. Set a
lower one of your own, before the message is sent:

```php
if (\count($hexes) > 1_000) {
    throw new BadRequestHttpException('A trace has at most 1000 hexagons.');
}

$traceId = $traces->add(new Trace($hexes));               // refuses at once a hexagon out of bounds
$bus->dispatch(new SimplifyTrace($traceId, 10, [$ford])); // $bus is a MessageBusInterface
```
