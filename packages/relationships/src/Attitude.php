<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Internal\Guard;

/**
 * What a link is at one moment: a label the campaign chooses — "friend", "rival", "owes-a-debt" — and a standing from
 * -3, hostile, to +3, devoted, which a graph colours and an NPC reads to know how to greet someone.
 */
final readonly class Attitude
{
    public const int MIN_STANDING = -3;

    public const int MAX_STANDING = 3;

    /**
     * @throws InvalidRelationship when the label is not a slug or the standing is out of its bounds
     */
    public function __construct(public string $label, public int $standing)
    {
        Guard::slug($label, 'The label of an attitude');
        Guard::between($standing, self::MIN_STANDING, self::MAX_STANDING, 'The standing of an attitude');
    }

    public function isHostile(): bool
    {
        return $this->standing < 0;
    }

    public function isFriendly(): bool
    {
        return $this->standing > 0;
    }

    public function equals(self $other): bool
    {
        return $this->label === $other->label && $this->standing === $other->standing;
    }
}
