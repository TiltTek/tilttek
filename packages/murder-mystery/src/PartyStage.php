<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

/**
 * Where a party stands: the roles handed out, the rounds played, the accusations made, then the solution revealed.
 */
enum PartyStage: string
{
    /** The host hands out the roles; nothing of the booklets is read yet. */
    case Casting = 'casting';

    /** The rounds, one after the other, each opening a part of every booklet and its clues. */
    case Playing = 'playing';

    /** Every round played: each guest names the culprit, and may change their mind until the reveal. */
    case Accusing = 'accusing';

    /** The solution shown to everyone, with whose accusation was right. */
    case Revealed = 'revealed';
}
