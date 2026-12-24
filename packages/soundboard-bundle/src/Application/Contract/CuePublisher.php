<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application\Contract;

use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Application\PlayerCue;

/**
 * Pushes a cue of the remote control to the players of a table. A publisher that cannot reach them logs it and does
 * not fail the remote control: a cue missed is a sound missed, nothing is kept to replay.
 */
interface CuePublisher
{
    public function publish(ResourceReference $table, PlayerCue $cue): void;
}
