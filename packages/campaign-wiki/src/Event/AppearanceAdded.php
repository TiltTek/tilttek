<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Event;

/**
 * A page was noted as appearing somewhere: what holds it and its reference there.
 */
final readonly class AppearanceAdded implements WikiEventInterface
{
    public function __construct(public string $page, public string $campaign, public string $kind, public string $reference)
    {
    }
}
