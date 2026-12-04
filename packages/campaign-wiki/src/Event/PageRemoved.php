<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Event;

/**
 * A page was erased, with its appearances.
 */
final readonly class PageRemoved implements WikiEventInterface
{
    public function __construct(public string $page, public string $campaign)
    {
    }
}
