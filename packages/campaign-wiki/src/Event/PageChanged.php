<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Event;

/**
 * A page changed: its names, what it describes, its blocks or its secret.
 */
final readonly class PageChanged implements WikiEventInterface
{
    public function __construct(public string $page, public string $campaign)
    {
    }
}
