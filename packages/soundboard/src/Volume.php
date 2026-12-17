<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A loudness as a whole percent, 0 for silence to 100 for the sound as recorded: never louder, so that no setting
 * can push a sound past what its creator mastered.
 */
final readonly class Volume
{
    public const int FULL = 100;

    /**
     * @throws InvalidSound when the percent is not between 0 and 100
     */
    public function __construct(public int $percent = self::FULL)
    {
        if ($percent < 0 || $percent > self::FULL) {
            throw InvalidSound::because(\sprintf('A volume is 0 to 100 percent, not %d.', $percent));
        }
    }

    /**
     * This volume heard through another, rounded down: 50 % through 50 % is 25 %.
     */
    public function through(self $other): self
    {
        return new self(intdiv($this->percent * $other->percent, self::FULL));
    }

    public function isSilent(): bool
    {
        return 0 === $this->percent;
    }
}
