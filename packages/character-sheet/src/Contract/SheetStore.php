<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Contract;

use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;

/**
 * Keeps the sheets, each at a version.
 */
interface SheetStore
{
    /**
     * The sheet, or null when none has the identifier.
     */
    public function sheet(string $id): ?CharacterSheet;

    /**
     * Keeps the sheet at the next version, and returns it. A sheet at version 0 is new; any other is kept only when the
     * store holds it at that version.
     *
     * @throws SheetConflict when the sheet is new and the store has one of its identifier, or the store holds it at
     *                       another version; nothing is kept
     */
    public function save(CharacterSheet $sheet): CharacterSheet;

    /**
     * Erases the sheet, when the store holds it at its version.
     *
     * @throws SheetConflict when the store holds it at another version, or not at all; nothing is erased
     */
    public function delete(CharacterSheet $sheet): void;
}
