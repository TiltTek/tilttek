<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Application\Contract;

use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacterBundle\Application\Exception\TakingRefused;

/**
 * Makes a character sheet of a rolled character, in the application: it knows who asks, what they may do and where the
 * sheets are kept. Without one, the pages offer no sheet.
 */
interface CharacterTaker
{
    /**
     * Whether the person of the current request may make a sheet of this character. The button is shown only then, and
     * the answer is asked again when it is pressed.
     */
    public function mayTake(RandomCharacter $character): bool;

    /**
     * Makes the sheet, and gives the address of the page that shows it.
     *
     * @throws TakingRefused with what the page says to the person, in their language
     */
    public function take(RandomCharacter $character): string;
}
