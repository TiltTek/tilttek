<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Contract;

use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Exception\EndingConflict;

/**
 * Keeps the endings, each at a version, with at most one open ending by sheet.
 */
interface EndingStoreInterface
{
    /**
     * The ending, or null when none has the identifier.
     */
    public function ending(string $id): ?Ending;

    /**
     * The endings of the sheet, open or not, in the order they were first kept.
     *
     * @return list<Ending>
     */
    public function endingsOf(string $sheet): array;

    /**
     * The open endings of the campaign, in the order they were first kept.
     *
     * @return list<Ending>
     */
    public function openIn(string $campaign): array;

    /**
     * How many endings the campaign holds, open or not.
     */
    public function countIn(string $campaign): int;

    /**
     * The endings of the sheets the member keeps, in every campaign, in the order they were first kept.
     *
     * @return list<Ending>
     */
    public function endingsOwnedBy(string $owner): array;

    /**
     * Keeps the ending at the next version, and returns it. An ending at version 0 is new; any other is kept only when
     * the store holds it at that version.
     *
     * @throws EndingConflict when the ending is new and the store has one of its identifier, or holds an open ending of
     *                        its sheet; or the store holds it at another version; nothing is kept
     */
    public function save(Ending $ending): Ending;

    /**
     * Erases the ending, when the store holds it at its version.
     *
     * @throws EndingConflict when the store holds it at another version, or not at all; nothing is erased
     */
    public function delete(Ending $ending): void;
}
