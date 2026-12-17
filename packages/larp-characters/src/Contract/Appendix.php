<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Contract;

use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\LarpCharactersExceptionInterface;
use Tilttek\LarpCharacters\Insert;

/**
 * What a source adds after the sheet of a character when a batch assembles it: the plots of tilttek/larp-plots, a
 * prologue, the relations. The batch drops the team's notes from the players' copy whatever the appendix gives.
 */
interface Appendix
{
    /**
     * The inserts for the character on that copy, in the order to print them; none to add nothing.
     *
     * @return list<Insert>
     *
     * @throws LarpCharactersExceptionInterface when the character cannot be assembled from this source
     */
    public function inserts(Character $character, Copy $copy): array;
}
