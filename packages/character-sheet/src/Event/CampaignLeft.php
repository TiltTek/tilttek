<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

/**
 * A sheet left a campaign, and the fields that campaign kept on it were erased.
 */
final readonly class CampaignLeft implements SheetEvent
{
    public function __construct(public string $sheet, public string $campaign)
    {
    }
}
