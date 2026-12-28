<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter\CharacterSheet;

use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Exception\SheetNotFound;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\RandomCharacter;

/**
 * The optional integration with `tilttek/character-sheet`: a rolled character fills a new sheet of its system, its
 * attribute values as the attributes, its name field as the name.
 *
 * ```php
 * $filler = new SheetFiller($sheets);
 * $sheet = $filler->create($roller->roll($rules), 'sheet-1', 'member-1', defaults: ['luck' => 0]);
 * ```
 *
 * The sheet checks the values against the bounds of the system, and wants a value for each of its attributes: those the
 * creation rules do not fill come from the defaults given. The character is not kept with the sheet: its seed and what
 * was edited by hand are the application's to keep if it wants them.
 *
 * It needs `tilttek/character-sheet`, which this package only suggests. It keeps no state: one instance serves every
 * request.
 */
final readonly class SheetFiller
{
    /**
     * @param string $nameField the field of the character that gives the name of the sheet when none is given
     */
    public function __construct(
        private CharacterSheets $sheets,
        private string $nameField = 'name',
    ) {
    }

    /**
     * Creates the sheet of the character, at the level given.
     *
     * @param ?string            $name     the name of the character on the sheet, or null for the text of its name
     *                                     field
     * @param array<string, int> $defaults the values of the attributes the creation rules do not fill, by key; a value
     *                                     the character has wins
     *
     * @throws InvalidEdit   when no name is given and the character has no name field, or one that is not a text
     * @throws SheetNotFound when no sheet rules are known for the system of the character
     * @throws InvalidSheet  when a value is out of the shape of a sheet
     * @throws SheetRefused  when an attribute of the system has no value, one is not of the system, or a value or the
     *                       level is beyond what the rules allow
     * @throws SheetConflict when a sheet has the identifier
     */
    public function create(RandomCharacter $character, string $id, string $owner, ?string $name = null, int $level = 1, array $defaults = []): CharacterSheet
    {
        return $this->sheets->create($id, $owner, $character->system, $name ?? $this->name($character), array_replace($defaults, $character->stats), $level);
    }

    /**
     * @throws InvalidEdit
     */
    private function name(RandomCharacter $character): string
    {
        $name = $character->field($this->nameField);
        if (!\is_string($name)) {
            throw InvalidEdit::because(\sprintf('The field "%s" of the character is not a text to name its sheet.', $this->nameField));
        }

        return $name;
    }
}
