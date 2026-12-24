<!-- phil-dev source-sha256=cb757e2c10d3fc66927529167367f2a010c4a17d73f47a683edb5819452f09f2 -->
# Calculs longs

Les bornes de `Limits` gardent chaque calcul dans des entiers de 64 bits. Elles ne le rendent pas assez court pour une
requête web : aux bornes, certains prennent plusieurs secondes.

## Ce qui prend du temps

Mesuré sur PHP 8.5, sur une machine de développement ; la même machine, occupée, a pris jusqu'à deux fois plus de temps.

| Calcul | Aux bornes | Temps |
|---|---|---|
| `Trace::simplified()` | 10 000 hexagones en zigzag qui se resserre, le pire cas | 17,9 s |
| `Spacing::sites()` | Tous les hexagones d'une carte de 512 × 512 comme candidats | 5,1 s |
| `ReliefGenerator::generate()` | 512 × 512 hexagones, huit octaves | 4,6 s |
| `Islands::of()` | Les îles d'une telle carte | 4 à 8 s |
| `EncounterZones::from()` | 60 traces serrées | 1,9 s |
| `Border::crossings()` | 1 000 bornes | 1,3 s |

`Trace::simplified()` est quadratique dans le pire cas, quand chaque coupe tombe à côté d'un bout de sa section : dix fois
plus d'hexagones prennent environ cent fois plus de temps. 1 000 hexagones dans le même zigzag prennent environ un tiers
de seconde. `simplifiedHexes()` fait le même calcul.

## Un long tracé en tâche de fond

Simplifiez un long tracé hors de la requête, et montrez le tracé entier jusqu'à ce que le tracé simplifié soit prêt. Avec
Symfony Messenger, que l'application installe puisque ce paquet ne le demande pas, le message porte l'identifiant du
tracé, pas ses hexagones :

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

`TraceStore` est à vous : il garde les tracés et leurs rangs simplifiés. Une tolérance ou une étape hors bornes le
restera : `UnrecoverableMessageHandlingException` dit à Messenger de ne pas réessayer.

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            App\Message\SimplifyTrace: async
```

`bin/console messenger:consume async` lance le processus qui traite les messages. Les autres calculs du tableau passent
en tâche de fond de la même façon.

## Les tracés envoyés par des membres

10 000 hexagones est la borne de la bibliothèque, pas celle d'un formulaire public : quelques tracés pareils occupent tous
les processus. Fixez une borne plus basse, à vous, avant d'envoyer le message :

```php
if (\count($hexes) > 1_000) {
    throw new BadRequestHttpException('A trace has at most 1000 hexagons.');
}

$traceId = $traces->add(new Trace($hexes));               // refuses at once a hexagon out of bounds
$bus->dispatch(new SimplifyTrace($traceId, 10, [$ford])); // $bus is a MessageBusInterface
```
