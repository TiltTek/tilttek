<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;

/**
 * The tables each `SeatsLeft` names.
 */
final readonly class Departures implements TableDepartures
{
    #[Override]
    public static function events(): array
    {
        return [SeatsLeft::class];
    }

    #[Override]
    public function tables(object $event): iterable
    {
        foreach ($event instanceof SeatsLeft ? $event->tables : [] as $table) {
            yield ResourceReference::fromString($table);
        }
    }
}
