<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Contract;

use Tilttek\PlayerHandbook\Edition;
use Tilttek\PlayerHandbook\Exception\HandbookConflict;

/**
 * Keeps the editions of each campaign's handbook and the last edition each player read. The service checks every rule
 * before it writes; the store keeps what it is given, and saves an edition only right after the latest it keeps, so
 * that two game masters never both publish the same number.
 */
interface HandbookStoreInterface
{
    /** The edition with the highest number, or null when the campaign has published none. */
    public function latest(string $campaign): ?Edition;

    public function edition(string $campaign, int $number): ?Edition;

    /**
     * @throws HandbookConflict when the number of the edition does not follow the latest kept
     */
    public function saveEdition(Edition $edition): void;

    /** The number of the last edition the player read, or null when they have read none. */
    public function lastRead(string $campaign, string $player): ?int;

    public function saveLastRead(string $campaign, string $player, int $edition): void;

    /** Forgets what the player read of the campaign's handbook. */
    public function forgetReader(string $campaign, string $player): void;
}
