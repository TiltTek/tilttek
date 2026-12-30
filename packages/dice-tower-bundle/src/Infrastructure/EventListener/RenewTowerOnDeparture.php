<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Infrastructure\EventListener;

use Tilttek\DiceTowerBundle\Application\Contract\TableDepartures;
use Tilttek\DiceTowerBundle\Application\DiceTower;

/**
 * Renews the topic of each table an event ends an access to. A renewal that fails is not hidden: the removal would seem
 * complete while the viewer still received the rolls.
 */
final readonly class RenewTowerOnDeparture
{
    public function __construct(
        private DiceTower $tower,
        private TableDepartures $departures,
    ) {
    }

    public function __invoke(object $event): void
    {
        $tables = [];

        foreach ($this->departures->tables($event) as $table) {
            $tables[$table->toString()] = $table;
        }

        foreach ($tables as $table) {
            $this->tower->renew($table);
        }
    }
}
