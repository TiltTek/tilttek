<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application\Contract;

use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\TowerEntry;

/**
 * Pushes a new entry of a tower to the viewers of its table. A publisher that cannot reach them does not fail the
 * roll: the entry is in the log, and the viewers read what they missed from it.
 */
interface TowerPublisher
{
    public function publish(TowerEntry $entry): void;

    /**
     * Tells the viewers of a former generation of the table's topic that it was renewed, without any entry: those
     * still allowed subscribe again to the new one.
     */
    public function renewed(ResourceReference $table, int $former): void;
}
