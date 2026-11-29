<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

/**
 * A sheet joined a campaign.
 */
final readonly class CampaignJoined implements SheetEvent
{
    public function __construct(public string $sheet, public string $campaign)
    {
    }
}
