<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Domain\Soundboard;

/**
 * The current viewer at a table that has a soundboard: who they are to it, and what it holds.
 */
final readonly class Seat
{
    public function __construct(
        public ResourceReference $table,
        public string $listener,
        public Soundboard $soundboard,
    ) {
    }

    public function isGameMaster(): bool
    {
        return $this->soundboard->isGameMaster($this->listener);
    }

    public function hasRemote(): bool
    {
        return $this->soundboard->hasRemote($this->listener);
    }
}
