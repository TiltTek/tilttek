<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Contract;

use Tilttek\MurderMystery\Exception\MysteryConflict;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;

/**
 * Keeps the scripts and their parties. The service checks every rule before it writes; the store keeps what it is
 * given, and saves a party only over the revision it was read at, so that two writers never both move the evening on.
 */
interface MysteryStoreInterface
{
    /** The mystery, or null when none has the identifier. */
    public function mystery(string $id): ?Mystery;

    public function saveMystery(Mystery $mystery): void;

    /** The party, or null when none has the identifier. */
    public function party(string $id): ?Party;

    /**
     * @throws MysteryConflict when the party does not follow the revision kept: another writer saved it first
     */
    public function saveParty(Party $party): void;
}
