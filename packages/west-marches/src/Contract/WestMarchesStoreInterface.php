<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Contract;

use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\GameMaster;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Region;

/**
 * Keeps the game masters, the roster, the board, the map and the reports of every campaign. The service checks every
 * rule before it writes; the store keeps what it is given, and saves a character, an outing, a region or a report only
 * over the revision it was read at, so that two writers never both fill the last seat of a party, take one character on
 * two outings, nor erase the text the other has just written.
 */
interface WestMarchesStoreInterface
{
    /**
     * The game masters of the campaign, active or not, in the order they were first kept.
     *
     * @return list<GameMaster>
     */
    public function gameMasters(string $campaign): array;

    public function saveGameMaster(GameMaster $gameMaster): void;

    /** The character, or null when none has the identifier. */
    public function character(string $id): ?Character;

    /**
     * The roster of the campaign, in the order the characters were first kept.
     *
     * @return list<Character>
     */
    public function characters(string $campaign): array;

    /**
     * @throws MarchesConflict when the character does not follow the revision kept: another writer saved it first
     */
    public function saveCharacter(Character $character): void;

    /** The outing, or null when none has the identifier. */
    public function outing(string $id): ?Outing;

    /**
     * The outings of the campaign, in the order they were first kept.
     *
     * @return list<Outing>
     */
    public function outings(string $campaign): array;

    /**
     * The outings of the campaign still proposed or scheduled, in the order they were first kept.
     *
     * @return list<Outing>
     */
    public function openOutings(string $campaign): array;

    /**
     * @throws MarchesConflict when the outing does not follow the revision kept: another writer saved it first
     */
    public function saveOuting(Outing $outing): void;

    /**
     * Keeps the outing with its new signup, in the party or on the waiting list, and the character that joins it, both
     * or neither.
     *
     * @throws MarchesConflict when the outing or the character does not follow the revision kept
     */
    public function saveSignup(Outing $outing, Character $character): void;

    /** The region, or null when none has the identifier. */
    public function region(string $id): ?Region;

    /**
     * The regions of the campaign, in the order they were first kept.
     *
     * @return list<Region>
     */
    public function regions(string $campaign): array;

    /**
     * @throws MarchesConflict when the region does not follow the revision kept: another writer saved it first
     */
    public function saveRegion(Region $region): void;

    /** The report of the outing, or null until it is played. */
    public function report(string $outing): ?OutingReport;

    /**
     * The reports of the outings of the campaign, in any order.
     *
     * @return list<OutingReport>
     */
    public function reports(string $campaign): array;

    /**
     * Keeps the report, the outing now played and the characters back from it, all or none.
     *
     * @param list<Character> $characters
     *
     * @throws MarchesConflict when the report, the outing or a character does not follow the revision kept
     */
    public function saveReport(OutingReport $report, Outing $outing, array $characters): void;

    /**
     * Keeps the report of an outing already played, its texts corrected.
     *
     * @throws MarchesConflict when no report is kept, or the report does not follow the revision kept
     */
    public function saveCorrectedReport(OutingReport $report): void;
}
