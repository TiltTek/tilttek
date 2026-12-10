<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use DateTimeImmutable;
use Tilttek\CampaignStats\Exception\InvalidCampaignStats;

/**
 * The span the statistics cover, both ends included.
 */
final readonly class Period
{
    private function __construct(public DateTimeImmutable $from, public DateTimeImmutable $until)
    {
    }

    public static function between(DateTimeImmutable $from, DateTimeImmutable $until): self
    {
        if ($until < $from) {
            throw InvalidCampaignStats::because('A period ends at or after it starts.');
        }

        return new self($from, $until);
    }

    public function contains(DateTimeImmutable $moment): bool
    {
        return $moment >= $this->from && $moment <= $this->until;
    }
}
