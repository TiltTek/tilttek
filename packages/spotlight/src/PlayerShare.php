<?php

declare(strict_types=1);

namespace Tilttek\Spotlight;

use DateTimeImmutable;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\Internal\Identifier;

/**
 * One player's count at a table: the milliseconds of their scenes already ended, how many scenes they were given, when
 * their last scene ended — null before their first — and since when they wait with a raised hand, or null.
 */
final readonly class PlayerShare
{
    /**
     * @throws InvalidSpotlight when the identifier is not one, or a count is below 0
     */
    public function __construct(
        public string $id,
        public int $held = 0,
        public int $scenes = 0,
        public ?DateTimeImmutable $lastSceneEndedAt = null,
        public ?DateTimeImmutable $waitingSince = null,
    ) {
        Identifier::check($id, 'a player');
        if ($held < 0 || $scenes < 0) {
            throw InvalidSpotlight::because('The time and the scenes of a player are 0 or more.');
        }
    }

    public function isWaiting(): bool
    {
        return $this->waitingSince instanceof DateTimeImmutable;
    }

    /**
     * The player given a new scene: one scene more, and no longer waiting.
     */
    public function given(): self
    {
        return new self($this->id, $this->held, $this->scenes + 1, $this->lastSceneEndedAt);
    }

    /**
     * The player whose scene ended at a moment, after so many milliseconds.
     */
    public function ended(int $millis, DateTimeImmutable $at): self
    {
        return new self($this->id, $this->held + $millis, $this->scenes, $at, $this->waitingSince);
    }

    public function waiting(?DateTimeImmutable $since): self
    {
        return new self($this->id, $this->held, $this->scenes, $this->lastSceneEndedAt, $since);
    }
}
