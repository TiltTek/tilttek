<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Contract;

use Tilttek\LarpCharacters\CareNote;
use Tilttek\LarpCharacters\Character;

/**
 * Where the site finds the care note of the player of a character: by the player it cast in the role, from
 * phil/participant-safety-info and phil/meal-planning. The library asks only once a reader holds the responsibility.
 */
interface CareNotes
{
    /**
     * The note of the player of the character, or null when the character is not cast or its player gave none.
     */
    public function of(Character $character): ?CareNote;
}
